<?php

namespace App\Services\Search;

use App\Support\Text;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Throwable;

class WebSearchService
{
    /**
     * @return array<int, array{title: string, url: string, snippet: string}>
     */
    public function search(string $query, int $limit = 6): array
    {
        $query = Text::collapse($query);
        if ($query === '') {
            return [];
        }

        if (filled(config('builder.search.brave_key'))) {
            return $this->brave($query, $limit);
        }

        return $this->duckDuckGo($query, $limit);
    }

    /**
     * @return array<int, array{title: string, url: string, snippet: string}>
     */
    private function brave(string $query, int $limit): array
    {
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'X-Subscription-Token' => (string) config('builder.search.brave_key'),
        ])
            ->timeout(config('builder.search.timeout'))
            ->get('https://api.search.brave.com/res/v1/web/search', [
                'q' => $query,
                'count' => $limit,
                'text_decorations' => false,
            ]);

        if (! $response->successful()) {
            throw new SearchUnavailable('Search provider returned HTTP '.$response->status().'.');
        }

        return collect($response->json('web.results') ?? [])
            ->take($limit)
            ->map(fn (array $item) => [
                'title' => Text::collapse((string) ($item['title'] ?? '')),
                'url' => (string) ($item['url'] ?? ''),
                'snippet' => Text::collapse(strip_tags((string) ($item['description'] ?? ''))),
            ])
            ->filter(fn (array $item) => $item['url'] !== '')
            ->values()
            ->all();
    }

    /**
     * DuckDuckGo's lightweight HTML endpoint needs no key, which keeps the app
     * working out of the box. It can rate-limit; callers handle that as a
     * search failure and ask the owner for a link instead.
     *
     * @return array<int, array{title: string, url: string, snippet: string}>
     */
    private function duckDuckGo(string $query, int $limit): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => config('builder.scrape.user_agent'),
                'Accept' => 'text/html',
            ])
                ->timeout(config('builder.search.timeout'))
                ->get((string) config('builder.search.endpoint'), ['q' => $query]);
        } catch (Throwable $e) {
            throw new SearchUnavailable('Web search is unreachable ('.$e->getMessage().').');
        }

        if (! $response->successful()) {
            throw new SearchUnavailable('Web search returned HTTP '.$response->status().'.');
        }

        $html = $response->body();
        if (str_contains($html, 'anomaly-modal') || str_contains(strtolower($html), 'unusual traffic')) {
            throw new SearchUnavailable('Web search is rate-limiting us right now.');
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($doc);

        $links = [];
        foreach ($xpath->query('//a[contains(@class, "result-link")]') ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $links[] = [
                'title' => Text::collapse($node->textContent),
                'url' => $this->unwrapDuckDuckGo($node->getAttribute('href')),
                'snippet' => '',
            ];
        }

        $snippets = [];
        foreach ($xpath->query('//td[contains(@class, "result-snippet")]') ?: [] as $node) {
            $snippets[] = Text::collapse($node->textContent);
        }

        $results = [];
        foreach (array_slice($links, 0, $limit) as $index => $link) {
            if ($link['url'] === '' || str_starts_with($link['url'], 'https://duckduckgo.com')) {
                continue;
            }
            $link['snippet'] = $snippets[$index] ?? '';
            $results[] = $link;
        }

        if ($results === []) {
            throw new SearchUnavailable('Web search returned no results we could read.');
        }

        return $results;
    }

    private function unwrapDuckDuckGo(string $href): string
    {
        if (str_starts_with($href, '//')) {
            $href = 'https:'.$href;
        }

        if (str_contains($href, 'uddg=')) {
            parse_str((string) parse_url($href, PHP_URL_QUERY), $params);
            if (! empty($params['uddg'])) {
                return urldecode((string) $params['uddg']);
            }
        }

        return $href;
    }
}
