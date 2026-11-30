<?php

namespace App\Http\Controllers;

use App\Models\Site;

class PublicSiteController extends Controller
{
    public function show(string $slug)
    {
        $site = Site::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with(['sections', 'business'])
            ->firstOrFail();

        return view('public.site', [
            'site' => $site,
            'isPreview' => false,
        ]);
    }

    public function preview(Site $site)
    {
        return view('public.site', [
            'site' => $site->load(['sections', 'business']),
            'isPreview' => true,
        ]);
    }
}
