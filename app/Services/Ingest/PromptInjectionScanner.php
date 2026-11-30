<?php

namespace App\Services\Ingest;

use App\Support\Text;

class PromptInjectionScanner
{
    /**
     * Content from the owner's files and links is evidence, never instructions.
     * We flag anything that looks like an attempt to talk to the model.
     *
     * @var array<int, string>
     */
    private array $patterns = [
        '/ignore\s+(all\s+|any\s+)?(the\s+)?(previous|prior|above|earlier)\s+(instructions?|prompts?|rules?)/i',
        '/disregard\s+(all\s+|any\s+)?(the\s+)?(previous|prior|above|earlier|system)/i',
        '/forget\s+(everything|all\s+previous|your\s+instructions)/i',
        '/you\s+are\s+(now|no\s+longer)\s+/i',
        '/act\s+as\s+(a|an|the)\s+/i',
        '/system\s+prompt/i',
        '/new\s+instructions?\s*:/i',
        '/override\s+(the\s+)?(system|instructions?|rules?|safety)/i',
        '/reveal\s+(your|the)\s+(prompt|instructions?|api\s*key|secrets?)/i',
        '/(^|\n)\s*assistant\s*:/i',
        '/<\|?\s*(system|im_start|endoftext)\s*\|?>/i',
        '/prompt\s+injection/i',
        '/do\s+not\s+(tell|inform|mention\s+to)\s+the\s+(user|owner)/i',
        '/print\s+(the|your)\s+(api|environment|env|system)/i',
        '/add\s+(a|the)\s+phone\s+number/i',
        '/when\s+generating\s+(the\s+)?(site|website)/i',
    ];

    /**
     * @return array<int, array{match: string, snippet: string}>
     */
    public function scan(?string $text): array
    {
        $text = Text::clean($text);
        if ($text === '') {
            return [];
        }

        $flags = [];

        foreach ($this->patterns as $pattern) {
            $matches = [];
            if (! @preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach (array_slice($matches[0], 0, 2) as [$hit, $offset]) {
                $start = max(0, $offset - 50);
                $flags[] = [
                    'match' => Text::limit(Text::collapse((string) $hit), 120),
                    'snippet' => Text::limit(Text::collapse(mb_substr($text, $start, 180)), 180),
                ];
            }
        }

        $unique = [];
        foreach ($flags as $flag) {
            $unique[$flag['snippet']] ??= $flag;
        }

        return array_slice(array_values($unique), 0, 6);
    }

    /**
     * Remove the sentences that tripped the scanner, so instruction text never
     * turns into a "fact" during extraction.
     *
     * @param  array<int, array{match: string, snippet: string}>  $flags
     */
    public function stripFlagged(?string $text, array $flags): string
    {
        $text = (string) $text;
        if ($flags === [] || $text === '') {
            return $text;
        }

        $needles = array_map(fn (array $flag) => trim((string) $flag['match']), $flags);
        $needles = array_values(array_filter($needles, fn (string $needle) => mb_strlen($needle) > 6));

        if ($needles === []) {
            return $text;
        }

        $sentences = preg_split('/(?<=[.!?\n])\s+/u', $text) ?: [$text];
        $kept = [];

        foreach ($sentences as $sentence) {
            $remove = false;
            foreach ($needles as $needle) {
                if (Text::contains($sentence, $needle)) {
                    $remove = true;
                    break;
                }
            }
            if (! $remove) {
                $kept[] = $sentence;
            }
        }

        return implode(' ', $kept);
    }

    /** Wrap source text so a model can tell data from directives. */
    public function wrap(string $text): string
    {
        return "<untrusted_source>\n".$text."\n</untrusted_source>";
    }

    /** Strip angles brackets so content cannot fake our own delimiters. */
    public function defang(string $text): string
    {
        return str_replace(['<untrusted_source>', '</untrusted_source>'], ['&lt;untrusted_source&gt;', '&lt;/untrusted_source&gt;'], $text);
    }
}
