<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class Text
{
    /** Remove control characters and zero-width tricks before anything else sees the text. */
    public static function clean(?string $text): string
    {
        $text = str_replace(["\u{200B}", "\u{200C}", "\u{200D}", "\u{FEFF}", "\u{2060}"], '', (string) $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $text) ?? '';
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return trim($text);
    }

    public static function collapse(?string $text): string
    {
        return trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', (string) $text) ?? '');
    }

    public static function paragraph(string $text): string
    {
        $text = self::clean($text);
        $text = preg_replace("/\n{2,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    public static function limit(?string $text, int $chars): string
    {
        $text = (string) $text;
        if (mb_strlen($text) <= $chars) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $chars - 1)).'…';
    }

    public static function firstSentence(?string $text, int $max = 160): ?string
    {
        $text = self::collapse(strip_tags((string) $text));
        if ($text === '') {
            return null;
        }

        $parts = preg_split('/(?<=[.!?])\s+/', $text, 2) ?: [$text];
        $sentence = $parts[0];

        if (mb_strlen($sentence) > $max) {
            $sentence = self::limit($sentence, $max);
        }

        return $sentence;
    }

    public static function normalizeValue(?string $value): string
    {
        $value = mb_strtolower(self::clean($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = preg_replace('/[^\p{L}\p{N}+@.\- ]/u', '', $value) ?? $value;

        return trim($value);
    }

    /** Digits only, for comparing phone numbers written in different styles. */
    public static function digits(?string $value): string
    {
    return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    public static function contains(?string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }

        return mb_stripos(self::collapse($haystack), self::collapse($needle)) !== false;
    }

    /** Human-readable text out of an HTML document, plus metadata worth keeping. */
    public static function fromHtml(string $html, string $baseUrl): array
    {
        $html = self::clean($html);

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($doc);

        $meta = [
            'title' => null,
            'description' => null,
            'jsonld' => [],
            'links' => [],
        ];

        foreach ($xpath->query('//title') ?: [] as $node) {
            $meta['title'] = self::collapse($node->textContent) ?: null;
            break;
        }

        foreach ($xpath->query('//meta[@name="description" or @property="og:description"]') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $content = self::collapse($node->getAttribute('content'));
                if ($content !== '') {
                    $meta['description'] ??= $content;
                }
            }
        }

        foreach ($xpath->query('//script[@type="application/ld+json"]') ?: [] as $node) {
            $decoded = json_decode(trim($node->textContent), true);
            if (is_array($decoded)) {
                $meta['jsonld'][] = $decoded;
            }
        }

        foreach ($xpath->query('//a[@href]') ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $href = trim($node->getAttribute('href'));
            if ($href !== '' && ! str_starts_with($href, '#') && ! str_starts_with($href, 'javascript:')) {
                $meta['links'][] = $href;
            }
        }

        // Drop everything a reader would never see.
        foreach (['//script', '//style', '//noscript', '//svg', '//iframe', '//form', '//head'] as $query) {
            foreach ($xpath->query($query) ?: [] as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $body = $xpath->query('//body')->item(0);
        $text = $body instanceof DOMNode ? $body->textContent : $doc->textContent;
        $text = self::clean($text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace("/\n\s*\n\s*\n+/u", "\n\n", $text) ?? $text;
        $text = implode("\n", array_filter(array_map('trim', explode("\n", $text)), fn ($line) => $line !== ''));

        return [
            'text' => self::limit($text, (int) config('builder.scrape.max_text', 40000)),
            'meta' => $meta,
        ];
    }

    /** Flatten schema.org JSON-LD blocks, however deeply they are nested. */
    public static function jsonLdNodes(array $data): array
    {
        $nodes = [];

        $walk = function ($value) use (&$walk, &$nodes) {
            if (! is_array($value)) {
                return;
            }
            if (isset($value['@graph']) && is_array($value['@graph'])) {
                $walk($value['@graph']);
            }
            if (isset($value['@type'])) {
                $nodes[] = $value;
            }
            foreach ($value as $child) {
                if (is_array($child) && ! isset($child['@type'])) {
                    $walk($child);
                }
            }
        };

        $walk($data);

        return $nodes;
    }
}
