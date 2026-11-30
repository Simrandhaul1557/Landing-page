<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\Intake\IntakeService;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class BusinessController extends Controller
{
    public function __construct(private readonly IntakeService $intake) {}

    public function index(): JsonResponse
    {
        return response()->json(Present::dashboard());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'string', 'max:255'],
            'google_url' => ['nullable', 'string', 'max:500'],
            'socials' => ['nullable'],
            'socials.*' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:12288', 'mimes:pdf,jpg,jpeg,png,webp,gif,txt,csv'],
        ]);

        @set_time_limit(300);

        $socials = $data['socials'] ?? [];
        if (is_string($socials)) {
            $socials = array_filter(array_map('trim', explode(',', $socials)));
        }

        $uploads = $request->file('files') ?? [];
        if ($uploads instanceof \Illuminate\Http\UploadedFile) {
            $uploads = [$uploads];
        }

        try {
            $business = $this->intake->create([
                'name' => $data['name'],
                'city' => $data['city'] ?? null,
                'website' => $data['website'] ?? null,
                'google_url' => $data['google_url'] ?? null,
                'socials' => (array) $socials,
                'notes' => $data['notes'] ?? null,
            ], (array) $uploads);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'We could not finish reading your sources. Nothing was saved. '.$e->getMessage(),
            ], 500);
        }

        return response()->json(Present::bundle($business->refresh()), 201);
    }

    public function show(Business $business): JsonResponse
    {
        return response()->json(Present::bundle($business));
    }

    public function research(Business $business): JsonResponse
    {
        @set_time_limit(180);

        try {
            $this->intake->research($business);
            $this->intake->refresh($business);
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json(Present::bundle($business->refresh()));
    }

    public function destroy(Business $business): Response
    {
        $business->delete();

        return response()->noContent();
    }
}
