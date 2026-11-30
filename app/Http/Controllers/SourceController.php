<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Source;
use App\Services\Intake\IntakeService;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SourceController extends Controller
{
    public function __construct(private readonly IntakeService $intake) {}

    public function store(Business $business, Request $request): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:500'],
            'kind' => ['nullable', 'in:website,social'],
        ]);

        @set_time_limit(180);

        $this->intake->addUrl($business, $data['url'], $data['kind'] ?? 'website');
        $this->intake->refresh($business);

        return response()->json(Present::bundle($business->refresh()));
    }

    public function upload(Business $business, Request $request): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:12288', 'mimes:pdf,jpg,jpeg,png,webp,gif,txt,csv'],
        ]);

        @set_time_limit(300);

        foreach ((array) $request->file('files') as $file) {
            $this->intake->addFile($business, $file);
        }

        $this->intake->refresh($business);

        return response()->json(Present::bundle($business->refresh()));
    }

    public function destroy(Business $business, Source $source): JsonResponse
    {
        abort_unless($source->business_id === $business->id, 404);

        $source->delete();
        $this->intake->refresh($business);

        return response()->json(Present::bundle($business->refresh()));
    }
}
