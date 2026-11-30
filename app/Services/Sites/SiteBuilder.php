<?php

namespace App\Services\Sites;

use App\Models\Business;
use App\Models\Site;
use App\Models\SiteSection;
use App\Services\AI\AiClient;
use App\Services\AI\AiComposer;
use App\Services\AI\AiUnavailable;
use App\Services\Facts\QuestionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SiteBuilder
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly AiComposer $aiComposer,
        private readonly OfflineComposer $offline,
        private readonly FactGuard $guard,
        private readonly QuestionFactory $questions,
    ) {}

    public function create(Business $business): Site
    {
        $site = Site::create([
            'business_id' => $business->id,
            'slug' => $this->uniqueSlug($business),
            'status' => 'draft',
            'mode' => $this->ai->available() ? 'ai' : 'offline',
            'theme' => ['palette' => 'sage', 'font' => 'serif'],
            'meta' => [],
        ]);

        $this->rebuild($site);

        return $site->refresh();
    }

    public function rebuild(Site $site): Site
    {
        $business = $site->business;
        $driver = $this->ai->available() ? 'ai' : 'offline';
        $fallback = null;
        $sections = [];

        if ($this->ai->available()) {
            try {
                $sections = $this->aiComposer->compose($business);
            } catch (AiUnavailable) {
                // The technical reason lives in ai_runs; the owner sees a plain
                // explanation of what happened instead.
                $fallback = 'The AI service did not respond just now, so this draft was written from your approved facts only. Try rebuilding when it is back.';
                $sections = $this->offline->compose($business);
                $driver = 'offline';
            }
        } else {
            $sections = $this->offline->compose($business);
        }

        if ($sections === []) {
            $sections = $this->offline->compose($business);
            $driver = 'offline';
        }

        $this->persist($site, $sections);

        $this->questions->sync($business);

        $site->mode = $driver;
        $site->last_error = $fallback;
        $site->meta = array_merge((array) $site->meta, [
            'tagline' => $sections[0]['subheading'] ?? null,
            'generated_at' => now()->toIso8601String(),
        ]);
        $site->save();

        return $site->refresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     */
    public function persist(Site $site, array $sections): void
    {
        $violations = $this->guard->inspect($site->business, $sections);
        $seenHero = false;

        DB::transaction(function () use ($site, $sections, $violations, &$seenHero) {
            $site->sections()->delete();

            foreach (array_values($sections) as $position => $section) {
                $type = (string) ($section['type'] ?? 'hero');
                if (! in_array($type, SiteSection::TYPES, true)) {
                    continue;
                }
                if ($type === 'hero') {
                    $seenHero = true;
                }

                $flags = (array) ($section['flags'] ?? []);
                if ($problem = $violations[$section['key'] ?? ''] ?? null) {
                    $flags['unverified'] = $problem;
                }

                SiteSection::create([
                    'site_id' => $site->id,
                    'key' => (string) ($section['key'] ?? $type).'-'.Str::lower(Str::random(4)),
                    'type' => $type,
                    'position' => $position,
                    'heading' => $section['heading'] ?? null,
                    'subheading' => $section['subheading'] ?? null,
                    'body' => $section['body'] ?? null,
                    'items' => $section['items'] ?? [],
                    'status' => ($section['status'] ?? 'ready') === 'ready' ? 'ready' : 'needs_input',
                    'flags' => $flags === [] ? null : $flags,
                    'facts' => [],
                ]);
            }

            if (! $seenHero) {
                SiteSection::create([
                    'site_id' => $site->id,
                    'key' => 'hero-fallback',
                    'type' => 'hero',
                    'position' => 0,
                    'heading' => $site->business->name,
                    'subheading' => $site->business->city,
                    'items' => [],
                    'status' => 'ready',
                ]);
            }
        });
    }

    public function addSection(Site $site, string $type): SiteSection
    {
        $defaults = [
            'hero' => ['heading' => $site->business->name, 'subheading' => $site->business->city],
            'about' => ['heading' => 'About us'],
            'services' => ['heading' => 'What we offer'],
            'pricing' => ['heading' => 'Prices'],
            'gallery' => ['heading' => 'Gallery'],
            'hours' => ['heading' => 'Opening hours'],
            'contact' => ['heading' => 'Get in touch'],
            'footer' => ['heading' => $site->business->name],
        ];

        return SiteSection::create([
            'site_id' => $site->id,
            'key' => $type.'-'.Str::lower(Str::random(4)),
            'type' => $type,
            'position' => (int) $site->sections()->max('position') + 1,
            'heading' => $defaults[$type]['heading'] ?? null,
            'subheading' => $defaults[$type]['subheading'] ?? null,
            'body' => '',
            'items' => [],
            'status' => 'needs_input',
            'flags' => ['missing' => [], 'new' => true],
        ]);
    }

    private function uniqueSlug(Business $business): string
    {
        $base = Str::slug($business->name.($business->city ? ' '.$business->city : '')) ?: 'site';
        $base = Str::limit($base, 60, '');
        $slug = $base;
        $suffix = 2;

        while (Site::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
