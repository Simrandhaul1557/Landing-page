<?php

namespace App\Services\Ingest;

use App\Support\Text;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class UrlFetcher
{
    /**
     * @return array{
     *     url: string, status: int, ok: bool, blocked: bool,
     *     reason: ?string, text: ?string, meta: array
     * }
     */
    public function fetch(string $url): array
    {
        $url = $this->normalizeUrl($url);
        $host = parse_url($url, PHP_URL_HOST) ?: '';

        $result = [
            'url' => $url,
            'status' => 0,
            'ok' => false,
            'blocked' => false,
            'reason' => null,
            'text' => null,
            'meta' => [],
        ];

        try {
            $response = Http::withHeaders([
                'User-Agent' => config('builder.scrape.user_agent'),
                'Accept' => 'text/html,application/xhtml+xml,application/pdf;q=0.8,*/*;q=0.5',
                'Accept-Language' => 'en-GB,en;q=0.9',
            ])
                ->timeout(config('builder.scrape.timeout'))
                ->withOptions([
                    'allow_redirects' => ['max' => 5, 'strict' => false, 'referer' => false],
                ])
                ->get($url);
        } catch (ConnectionException $e) {
            $result['reason'] = 'We could not reach that link ('.$e->getMessage().').';

            return $result;
        }

        $result['status'] = $response->status();
        $contentType = strtolower((string) $response->header('Content-Type'));

        if (str_contains($contentType, 'application/pdf')) {
            $result['reason'] = 'That link is a PDF. Download it and upload it instead so we can read it properly.';
            $result['blocked'] = true;

            return $result;
        }

        if ($result['status'] >= 400) {
            $result['blocked'] = in_array($result['status'], [401, 403, 429, 999], true);
            $result['reason'] = $result['blocked']
                ? "That site refused our automated reader (HTTP {$result['status']}). Paste your details or upload a screenshot instead."
                : "That link returned HTTP {$result['status']}.";

            return $result;
        }

        $body = Text::clean($response->body());
        if (strlen($body) > (int) config('builder.scrape.max_bytes')) {
            $body = substr($body, 0, (int) config('builder.scrape.max_bytes'));
        }

        $parsed = Text::fromHtml($body, $url);
        $text = $parsed['text'];

        $loginWall = (bool) preg_match(
            '/enable (javascript|js)|log ?in to (continue|see)|sign ?in to (continue|see)|cookies? to continue|access denied|are you a robot|unusual traffic/i',
            $text
        );

        $knownWall = collect(config('builder.scrape.blocked_hosts', []))
            ->contains(fn (string $blockedHost) => $host === $blockedHost || str_ends_with($host, '.'.$blockedHost));

        $result['meta'] = $parsed['meta'];

        if ($loginWall || ($knownWall && mb_strlen($text) < 1200)) {
            $result['blocked'] = true;
            $result['reason'] = $knownWall
                ? ucfirst(preg_replace('/^www\./', '', $host)).' hides its content from automated readers. Copy the text you want us to use, or upload a screenshot or PDF.'
                : 'That page showed a login or cookie wall. Paste the details you want us to use instead.';

            return $result;
        }

        if (mb_strlen($text) < 80) {
            $result['reason'] = 'That page had almost no readable text. Paste the details or upload your document instead.';

            return $result;
        }

        $result['ok'] = true;
        $result['text'] = $text;

        return $result;
    }

    public function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if (! preg_match('~^https?://~i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        return $url;
    }

    public function host(string $url): string
    {
        return strtolower((string) parse_url($this->normalizeUrl($url), PHP_URL_HOST));
    }

    public function isGoogleBusinessUrl(string $url): bool
    {
        $host = $this->host($url);

        return str_contains($host, 'google.') && (
            str_contains($url, 'maps')
            || str_contains($url, 'business')
            || str_contains($url, '/search')
            || str_contains($host, 'g.page')
            || str_contains($host, 'goo.gl')
        );
    }
}
