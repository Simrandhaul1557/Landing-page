<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Site;
use App\Services\Sites\SiteBuilder;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class SiteController extends Controller
{
    public function __construct(private readonly SiteBuilder $builder) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
        ]);

        @set_time_limit(300);

        $business = Business::findOrFail($data['business_id']);

        try {
            $site = $this->builder->create($business);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'We could not build the site just now. Your facts are safe – try again in a moment. '.$e->getMessage(),
            ], 503);
        }

        return response()->json(Present::site($site), 201);
    }

    public function show(Site $site): JsonResponse
    {
        return response()->json(Present::site($site));
    }

    public function update(Site $site, Request $request): JsonResponse
    {
        $data = $request->validate([
            'theme.palette' => ['nullable', 'in:'.implode(',', array_keys(Site::THEMES))],
            'theme.font' => ['nullable', 'in:serif,sans'],
        ]);

        $theme = array_merge((array) $site->theme, array_filter($data['theme'] ?? []));
        $site->theme = $theme;
        $site->save();

        return response()->json(Present::site($site->refresh()));
    }

    public function publish(Site $site): JsonResponse
    {
        $ready = $site->sections()->where('status', 'ready')->count();

        if ($ready === 0) {
            return response()->json([
                'message' => 'Nothing is ready to publish yet. Add a section or answer a question first.',
            ], 422);
        }

        $site->status = 'published';
        $site->published_at = $site->published_at ?? now();
        $site->save();

        return response()->json(Present::site($site->refresh()));
    }

    public function unpublish(Site $site): JsonResponse
    {
        $site->status = 'draft';
        $site->save();

        return response()->json(Present::site($site->refresh()));
    }

    public function regenerate(Site $site): JsonResponse
    {
        @set_time_limit(300);

        try {
            $site = $this->builder->rebuild($site);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Rebuilding the whole site failed. Your draft is unchanged. '.$e->getMessage(),
            ], 503);
        }

        return response()->json(Present::site($site));
    }
}
