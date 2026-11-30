<?php

namespace App\Services\Facts;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Source;
use App\Support\Text;

class FactStore
{
    /**
     * @param  array<int, array{field: string, value: string, quote?: ?string, confidence?: float}>  $facts
     */
    public function record(Business $business, ?Source $source, array $facts, string $origin = 'source', bool $choose = false): int
    {
        $written = 0;

        foreach ($facts as $fact) {
            $field = (string) ($fact['field'] ?? '');
            $value = trim((string) ($fact['value'] ?? ''));

            if (! in_array($field, Business::factFields(), true) || $value === '') {
                continue;
            }

            $value = Text::limit(Text::clean($value), 300);
            $normalized = Text::limit(Text::normalizeValue($value), 400);
            if ($normalized === '') {
                continue;
            }

            $existing = Fact::query()
                ->where('business_id', $business->id)
                ->where('field', $field)
                ->where('normalized', $normalized)
                ->first();

            if ($existing) {
                $existing->confidence = max((float) $existing->confidence, (float) ($fact['confidence'] ?? 0.6));
                if ($origin === 'user') {
                    $existing->origin = 'user';
                    $existing->status = 'chosen';
                }
                $existing->save();
                continue;
            }

            Fact::create([
                'business_id' => $business->id,
                'source_id' => $source?->id,
                'field' => $field,
                'value' => $value,
                'normalized' => $normalized,
                'quote' => isset($fact['quote']) && $fact['quote'] ? Text::limit(Text::clean($fact['quote']), 240) : null,
                'origin' => $origin,
                'confidence' => min(1, max(0, (float) ($fact['confidence'] ?? 0.6))),
                'status' => $choose ? 'chosen' : 'proposed',
            ]);

            $written++;
        }

        if ($choose) {
            $this->rejectSiblings($business, $facts);
        }

        return $written;
    }

    public function addManual(Business $business, string $field, string $value): Fact
    {
        $this->record($business, null, [
            ['field' => $field, 'value' => $value, 'quote' => 'Provided by you', 'confidence' => 1.0],
        ], 'user', true);

        return Fact::query()
            ->where('business_id', $business->id)
            ->where('field', $field)
            ->where('origin', 'user')
            ->latest('id')
            ->firstOrFail();
    }

    /** The owner picked one value; every other candidate for that field loses. */
    public function choose(Business $business, string $field, string $value, ?int $factId = null): Fact
    {
        $target = null;

        if ($factId) {
            $target = Fact::query()
                ->where('business_id', $business->id)
                ->where('field', $field)
                ->find($factId);
        }

        if (! $target) {
            $normalized = Text::limit(Text::normalizeValue($value), 400);
            $target = Fact::query()
                ->where('business_id', $business->id)
                ->where('field', $field)
                ->where('normalized', $normalized)
                ->first();
        }

        if (! $target) {
            $target = Fact::create([
                'business_id' => $business->id,
                'field' => $field,
                'value' => Text::limit(Text::clean($value), 300),
                'normalized' => Text::limit(Text::normalizeValue($value), 400),
                'quote' => 'Provided by you',
                'origin' => 'user',
                'confidence' => 1.0,
                'status' => 'chosen',
            ]);
        }

        Fact::query()
            ->where('business_id', $business->id)
            ->where('field', $field)
            ->where('id', '!=', $target->id)
            ->where('status', '!=', 'rejected')
            ->update(['status' => 'rejected']);

        $target->status = 'chosen';
        $target->save();

        return $target;
    }

    private function rejectSiblings(Business $business, array $facts): void
    {
        $fields = collect($facts)->pluck('field')->filter()->unique();

        foreach ($fields as $field) {
            if (in_array($field, Business::listFields(), true)) {
                continue;
            }

            $kept = Fact::query()
                ->where('business_id', $business->id)
                ->where('field', $field)
                ->where('status', 'chosen')
                ->pluck('id');

            if ($kept->isNotEmpty()) {
                Fact::query()
                    ->where('business_id', $business->id)
                    ->where('field', $field)
                    ->whereNotIn('id', $kept)
                    ->where('status', 'proposed')
                    ->update(['status' => 'rejected']);
            }
        }
    }
}
