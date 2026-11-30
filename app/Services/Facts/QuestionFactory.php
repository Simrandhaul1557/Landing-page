<?php

namespace App\Services\Facts;

use App\Models\Business;
use App\Models\Question;

class QuestionFactory
{
    /** Keep the owner's queue short: only gaps that change the website. */
    public function sync(Business $business): void
    {
        $facts = $business->approvedFacts();
        $services = $business->valuesFor('service');
        $prices = $business->valuesFor('price');
        $asked = [];

        $ask = function (string $field, string $prompt, string $reason, ?array $options = null) use ($business, &$asked) {
            if (isset($asked[$field])) {
                return;
            }
            $asked[$field] = true;

            $exists = Question::query()
                ->where('business_id', $business->id)
                ->where('field', $field)
                ->where('status', 'open')
                ->exists();

            if (! $exists) {
                Question::create([
                    'business_id' => $business->id,
                    'field' => $field,
                    'prompt' => $prompt,
                    'reason' => $reason,
                    'options' => $options,
                    'status' => 'open',
                ]);
            }
        };

        if (blank($facts->get('city'))) {
            $ask(
                'city',
                'Which town or city are you based in?',
                'We only put your location on the site when we know it.'
            );
        }

        if (blank($facts->get('about')) && $business->valuesFor('about')->isEmpty()) {
            $ask(
                'about',
                'In a sentence or two, what should new customers know about you?',
                'No description was found in what you shared, and we will not make one up.'
            );
        }

        if ($services->isEmpty() && $prices->isEmpty()) {
            $ask(
                'service',
                'What do you sell, or what services do you offer?',
                'No services or price list were found in your files or links.'
            );
        }

        if (blank($facts->get('phone')) && blank($facts->get('email'))) {
            $ask(
                'contact',
                'What phone number or email should customers use?',
                'We could not find a contact detail we trust, so the contact section is paused.'
            );
        }

        foreach ($business->conflicts() as $field => $factsForField) {
            $values = $factsForField->pluck('value')->unique()->values()->all();
            $ask(
                'conflict:'.$field,
                'Your sources disagree about your '.str_replace('_', ' ', $field).'. Which one is right?',
                'We found '.count($values).' different values. We will not guess which is current.',
                $values
            );
        }

        // Close conflict questions that no longer apply.
        Question::query()
            ->where('business_id', $business->id)
            ->where('status', 'open')
            ->where('field', 'like', 'conflict:%')
            ->get()
            ->each(function (Question $question) use ($business) {
                $field = str_replace('conflict:', '', $question->field);
                if (! array_key_exists($field, $business->conflicts())) {
                    $question->update(['status' => 'answered']);
                }
            });
    }

    public function openCount(Business $business): int
    {
        return Question::query()
            ->where('business_id', $business->id)
            ->where('status', 'open')
            ->count();
    }
}
