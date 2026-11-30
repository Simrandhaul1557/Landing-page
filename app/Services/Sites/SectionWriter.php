<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\SiteSection;
use App\Services\AI\AiClient;
use App\Services\AI\AiComposer;
use App\Services\AI\AiUnavailable;
use App\Support\Text;

class SectionWriter
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly AiComposer $aiComposer,
        private readonly OfflineComposer $offline,
        private readonly FactGuard $guard,
    ) {}

    /**
     * @return array{content: array<string, mixed>, driver: string, note: ?string, unverified: array}
     *
     * @throws AiUnavailable
     */
    public function regenerate(Site $site, SiteSection $section, string $instruction): array
    {
        $business = $site->business;
        $note = null;

        if ($this->ai->available()) {
            try {
                $content = $this->aiComposer->regenerateSection($business, $section, $instruction);
                $content['type'] = $section->type;
                $content['key'] = $section->key;

                return [
                    'content' => $content,
                    'driver' => 'ai',
                    'note' => null,
                    'unverified' => $this->guard->inspect($business, [$content])[$section->key] ?? [],
                ];
            } catch (AiUnavailable $e) {
                $note = 'The AI service is unavailable ('.$e->getMessage().'), so we rebuilt this section from your approved facts.';
            }
        } else {
            $note = 'No AI key is configured, so this section was rebuilt from your approved facts.';
        }

        $content = $this->offlineFor($site, $section);
        if ($content === null) {
            throw new AiUnavailable($note.' We could not rebuild a "'.$section->type.'" section because your facts do not cover it yet.');
        }

        if (preg_match('/short|brief|concise|trim/i', $instruction)) {
            $content['body'] = $content['body'] ? Text::firstSentence($content['body'], 220) : null;
        }

        $content['type'] = $section->type;
        $content['key'] = $section->key;

        return [
            'content' => $content,
            'driver' => 'offline',
            'note' => $note,
            'unverified' => $this->guard->inspect($business, [$content])[$section->key] ?? [],
        ];
    }

    /** @return array<string, mixed>|null */
    private function offlineFor(Site $site, SiteSection $section): ?array
    {
        $sections = $this->offline->compose($site->business);

        foreach ($sections as $candidate) {
            if (($candidate['type'] ?? null) === $section->type) {
                return $candidate;
            }
        }

        return null;
    }
}
