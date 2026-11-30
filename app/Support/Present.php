<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\Source;
use App\Services\AI\AiClient;

class Present
{
    public static function dashboard(): array
    {
        $businesses = Business::query()->latest()->limit(50)->get();

        return [
            'businesses' => $businesses->map(fn (Business $business) => self::business($business))->all(),
            'stats' => [
                'businesses' => $businesses->count(),
                'published' => Site::where('status', 'published')->count(),
                'questions' => Question::where('status', 'open')->count(),
                'facts' => Fact::count(),
            ],
        ];
    }

    public static function business(Business $business): array
    {
        $site = $business->sites()->first();

        return [
            'id' => $business->id,
            'name' => $business->name,
            'city' => $business->city,
            'website' => $business->website,
            'status' => $business->status,
            'created_at' => $business->created_at?->toIso8601String(),
            'site' => $site ? [
                'id' => $site->id,
                'slug' => $site->slug,
                'status' => $site->status,
                'mode' => $site->mode,
                'public_path' => $site->publicPath(),
                'published_at' => $site->published_at?->toIso8601String(),
            ] : null,
            'open_questions' => $business->questions()->where('status', 'open')->count(),
            'facts' => $business->facts()->count(),
        ];
    }

    public static function bundle(Business $business): array
    {
        $business->load(['sources.files', 'questions', 'files', 'sites']);
        $facts = $business->facts()->with('source')->orderBy('field')->get();

        $grouped = [];
        foreach ($facts as $fact) {
            $grouped[$fact->field][] = self::fact($fact);
        }

        $conflicts = [];
        foreach ($business->conflicts() as $field => $fieldFacts) {
            $conflicts[$field] = $fieldFacts->pluck('value')->unique()->values()->all();
        }

        $questions = $business->questions
            ->sortBy(fn (Question $q) => [$q->status === 'open' ? 0 : 1, $q->id])
            ->values()
            ->map(fn (Question $q) => [
                'id' => $q->id,
                'field' => $q->field,
                'prompt' => $q->prompt,
                'reason' => $q->reason,
                'options' => $q->options ?? [],
                'answer' => $q->answer,
                'status' => $q->status,
            ])->all();

        $photos = $business->files()->where('is_image', true)->get()->map(fn ($file) => [
            'id' => $file->id,
            'name' => $file->original_name,
            'url' => '/storage/'.$file->path,
        ])->values()->all();

        return [
            'business' => [
                'id' => $business->id,
                'name' => $business->name,
                'city' => $business->city,
                'website' => $business->website,
                'google_url' => $business->google_url,
                'socials' => $business->socials ?? [],
                'status' => $business->status,
            ],
            'sources' => $business->sources->map(fn (Source $source) => [
                'id' => $source->id,
                'kind' => $source->kind,
                'label' => $source->label,
                'url' => $source->url,
                'status' => $source->status,
                'http_status' => $source->http_status,
                'error' => $source->error,
                'chars' => mb_strlen((string) $source->content),
                'preview' => Text::limit(Text::collapse((string) $source->content), 320),
                'injection_flags' => $source->injection_flags ?? [],
                'fetched_at' => $source->fetched_at?->toIso8601String(),
                'meta' => [
                    'pages' => $source->meta['pages'] ?? null,
                    'query' => $source->meta['query'] ?? null,
                    'results' => array_slice((array) ($source->meta['results'] ?? []), 0, 5),
                ],
            ])->values()->all(),
            'files' => $business->files->map(fn ($file) => [
                'id' => $file->id,
                'name' => $file->original_name,
                'mime' => $file->mime,
                'size' => $file->size,
                'is_image' => $file->is_image,
                'url' => '/storage/'.$file->path,
            ])->values()->all(),
            'photos' => $photos,
            'facts' => $grouped,
            'conflicts' => (object) $conflicts,
            'questions' => $questions,
            'open_questions' => collect($questions)->where('status', 'open')->count(),
            'counts' => [
                'sources' => $business->sources->count(),
                'facts' => $facts->count(),
                'approved' => $business->approvedFacts()->count(),
                'open_questions' => collect($questions)->where('status', 'open')->count(),
            ],
            'ai' => self::ai(),
            'site' => $business->sites->first() ? self::site($business->sites->first()) : null,
        ];
    }

    public static function fact(Fact $fact): array
    {
        return [
            'id' => $fact->id,
            'value' => $fact->value,
            'quote' => $fact->quote,
            'origin' => $fact->origin,
            'confidence' => (float) $fact->confidence,
            'status' => $fact->status,
            'source' => $fact->source ? [
                'id' => $fact->source->id,
                'label' => $fact->source->label,
                'kind' => $fact->source->kind,
                'url' => $fact->source->url,
            ] : null,
        ];
    }

    public static function site(Site $site): array
    {
        $site->loadMissing(['sections', 'business']);

        $missing = [];
        $unverified = [];
        foreach ($site->sections as $section) {
            foreach ((array) ($section->flags['missing'] ?? []) as $field) {
                $missing[$field] = true;
            }
            if (! empty($section->flags['unverified'])) {
                $unverified[$section->id] = $section->flags['unverified'];
            }
        }

        $warnings = [];
        if ($site->mode === 'offline') {
            $warnings[] = $site->last_error
                ?: 'No AI key is configured, so this draft was written from your approved facts only.';
        }

        return [
            'id' => $site->id,
            'business_id' => $site->business_id,
            'business_name' => $site->business?->name,
            'slug' => $site->slug,
            'status' => $site->status,
            'mode' => $site->mode,
            'theme' => $site->theme ?? ['palette' => 'sage', 'font' => 'serif'],
            'themes' => Site::THEMES,
            'published_at' => $site->published_at?->toIso8601String(),
            'public_path' => $site->publicPath(),
            'preview_path' => '/preview/'.$site->id,
            'last_error' => $site->last_error,
            'warnings' => $warnings,
            'missing_fields' => array_keys($missing),
            'sections' => $site->sections->sortBy('position')->values()->map(fn (SiteSection $section) => self::section($section))->all(),
            'open_questions' => $site->business
                ? $site->business->questions()->where('status', 'open')->get(['id', 'field', 'prompt', 'options'])->toArray()
                : [],
            'hidden_sections' => $site->sections->where('status', 'needs_input')->count(),
        ];
    }

    public static function section(SiteSection $section): array
    {
        return [
            'id' => $section->id,
            'key' => $section->key,
            'type' => $section->type,
            'position' => $section->position,
            'heading' => $section->heading,
            'subheading' => $section->subheading,
            'body' => $section->body,
            'items' => $section->items ?? [],
            'status' => $section->status,
            'flags' => $section->flags ?? [],
            'updated_at' => $section->updated_at?->toIso8601String(),
        ];
    }

    public static function ai(): array
    {
        $client = app(AiClient::class);

        return [
            'driver' => $client->driver(),
            'available' => $client->available(),
            'model' => $client->available() ? $client->model() : null,
        ];
    }
}
