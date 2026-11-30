<?php

namespace App\Http\Controllers;

use App\Support\Present;
use Illuminate\Http\JsonResponse;

class StatusController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'ai' => Present::ai(),
            'search' => [
                'provider' => filled(config('builder.search.brave_key')) ? 'brave' : 'duckduckgo',
            ],
            'app' => [
                'name' => config('app.name'),
                'version' => '1.0.0',
            ],
        ]);
    }
}
