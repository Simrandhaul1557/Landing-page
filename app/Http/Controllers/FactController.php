<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\Facts\FactStore;
use App\Services\Facts\QuestionFactory;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FactController extends Controller
{
    public function __construct(
        private readonly FactStore $facts,
        private readonly QuestionFactory $questions,
    ) {}

    public function store(Business $business, Request $request): JsonResponse
    {
        $data = $request->validate([
            'field' => ['required', 'in:'.implode(',', Business::factFields())],
            'value' => ['required', 'string', 'max:300'],
        ]);

        $this->facts->addManual($business, $data['field'], $data['value']);
        $this->questions->sync($business);
        $this->markSitesStale($business);

        return response()->json(Present::bundle($business->refresh()));
    }

    public function choose(Business $business, Request $request): JsonResponse
    {
        $data = $request->validate([
            'field' => ['required', 'in:'.implode(',', Business::factFields())],
            'value' => ['required', 'string', 'max:300'],
            'fact_id' => ['nullable', 'integer'],
        ]);

        $this->facts->choose($business, $data['field'], $data['value'], $data['fact_id'] ?? null);
        $this->questions->sync($business);
        $this->markSitesStale($business);

        return response()->json(Present::bundle($business->refresh()));
    }

    private function markSitesStale(Business $business): void
    {
        foreach ($business->sites as $site) {
            $site->meta = array_merge((array) $site->meta, ['stale' => true]);
            $site->save();
        }
    }
}
