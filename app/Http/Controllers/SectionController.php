<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\SiteSection;
use App\Services\AI\AiUnavailable;
use App\Services\Sites\SectionWriter;
use App\Services\Sites\SiteBuilder;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class SectionController extends Controller
{
    public function __construct(
        private readonly SectionWriter $writer,
        private readonly SiteBuilder $builder,
    ) {}

    public function update(Site $site, SiteSection $section, Request $request): JsonResponse
    {
        $this->ensureBelongs($site, $section);

        $data = $request->validate([
            'heading' => ['nullable', 'string', 'max:200'],
            'subheading' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:6000'],
            'items' => ['nullable', 'array', 'max:40'],
            'items.*' => ['array'],
            'status' => ['nullable', 'in:ready,needs_input'],
        ]);

        $section->recordRevision('Edited by you');

        $section->heading = $data['heading'] ?? $section->heading;
        $section->subheading = $data['subheading'] ?? null;
        $section->body = $data['body'] ?? null;
        $section->status = $data['status'] ?? 'ready';

        if (array_key_exists('items', $data) && is_array($data['items'])) {
            $section->items = $this->cleanItems($data['items']);
        }

        $flags = (array) ($section->flags ?? []);
        unset($flags['new'], $flags['unverified']);
        $section->flags = $flags === [] ? null : $flags;
        $section->save();

        return response()->json(Present::site($site->refresh()));
    }

    public function regenerate(Site $site, SiteSection $section, Request $request): JsonResponse
    {
        $this->ensureBelongs($site, $section);

        $data = $request->validate([
            'instruction' => ['nullable', 'string', 'max:500'],
        ]);

        @set_time_limit(180);

        try {
            $result = $this->writer->regenerate($site, $section, (string) ($data['instruction'] ?? ''));
        } catch (AiUnavailable $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'site' => Present::site($site->refresh()),
            ], 503);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'That section did not regenerate. Nothing was changed. '.$e->getMessage(),
            ], 503);
        }

        $section->recordRevision($result['driver'] === 'ai' ? 'Regenerated with AI' : 'Rebuilt from facts');

        $content = $result['content'];
        $section->heading = $content['heading'] ?? $section->heading;
        $section->subheading = $content['subheading'] ?? null;
        $section->body = $content['body'] ?? null;
        $section->items = $content['items'] ?? [];
        $section->status = 'ready';

        $flags = (array) ($section->flags ?? []);
        unset($flags['new'], $flags['unverified']);
        if (! empty($result['unverified'])) {
            $flags['unverified'] = $result['unverified'];
        }
        $section->flags = $flags === [] ? null : $flags;
        $section->save();

        return response()->json([
            'site' => Present::site($site->refresh()),
            'note' => $result['note'],
            'driver' => $result['driver'],
        ]);
    }

    public function store(Site $site, Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', SiteSection::TYPES)],
        ]);

        $this->builder->addSection($site, $data['type']);

        return response()->json(Present::site($site->refresh()), 201);
    }

    public function destroy(Site $site, SiteSection $section): JsonResponse
    {
        $this->ensureBelongs($site, $section);

        if ($section->type === 'hero' && $site->sections()->where('type', 'hero')->count() === 1) {
            return response()->json(['message' => 'A website needs its hero section. Edit it instead of deleting it.'], 422);
        }

        $section->delete();

        return response()->json(Present::site($site->refresh()));
    }

    public function move(Site $site, SiteSection $section, Request $request): JsonResponse
    {
        $this->ensureBelongs($site, $section);

        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        $ids = $site->sections()->orderBy('position')->orderBy('id')->pluck('id')->all();
        $index = array_search($section->id, $ids, true);

        if ($index === false) {
            return response()->json(Present::site($site->refresh()));
        }

        $target = $data['direction'] === 'up' ? $index - 1 : $index + 1;

        if (! isset($ids[$target])) {
            return response()->json(Present::site($site->refresh()));
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        foreach ($ids as $position => $id) {
            SiteSection::where('id', $id)->update(['position' => $position]);
        }

        return response()->json(Present::site($site->refresh()));
    }

    private function ensureBelongs(Site $site, SiteSection $section): void
    {
        abort_unless($section->site_id === $site->id, 404);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, string>>
     */
    private function cleanItems(array $items): array
    {
        $clean = [];

        foreach ($items as $item) {
            if (is_string($item)) {
                $item = ['text' => $item];
            }
            if (! is_array($item)) {
                continue;
            }
            $row = [];
            foreach ($item as $key => $value) {
                if (is_scalar($value) && trim((string) $value) !== '') {
                    $row[(string) $key] = mb_substr(strip_tags((string) $value), 0, 500);
                }
            }
            if ($row !== []) {
                $clean[] = $row;
            }
        }

        return $clean;
    }
}
