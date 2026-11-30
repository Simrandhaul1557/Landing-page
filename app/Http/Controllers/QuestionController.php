<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Question;
use App\Services\Facts\FactStore;
use App\Services\Facts\QuestionFactory;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function __construct(
        private readonly FactStore $facts,
        private readonly QuestionFactory $questions,
    ) {}

    public function answer(Business $business, Question $question, Request $request): JsonResponse
    {
        abort_unless($question->business_id === $business->id, 404);

        $data = $request->validate([
            'answer' => ['required', 'string', 'max:2000'],
        ]);

        $answer = trim($data['answer']);
        $field = $question->field;

        if (str_starts_with($field, 'conflict:')) {
            $this->facts->choose($business, substr($field, strlen('conflict:')), $answer);
        } elseif ($field === 'contact') {
            if (filter_var($answer, FILTER_VALIDATE_EMAIL)) {
                $this->facts->choose($business, 'email', $answer);
            } elseif (preg_match('/[+\d][\d\s().\-]{6,}/', $answer)) {
                $this->facts->choose($business, 'phone', $answer);
            } else {
                $this->facts->choose($business, 'email', $answer);
            }
        } elseif ($field === 'identity') {
            // Only now, after the owner picked their own page, do we read it.
            if (preg_match('#https?://[^\s—]+#', $answer, $m)) {
                $url = rtrim($m[0], '.,)');
                $business->website = $business->website ?: $url;
                $business->save();

                $already = $business->sources()->where('url', $url)->exists();
                if (! $already) {
                    app(\App\Services\Intake\IntakeService::class)->addUrl($business, $url, 'website');
                }
            }
        } elseif ($field === 'google_details') {
            $this->captureGoogleDetails($business, $answer);
        } elseif (in_array($field, Business::factFields(), true)) {
            $this->facts->choose($business, $field, $answer);
        }

        $question->update(['answer' => $answer, 'status' => 'answered']);
        $this->questions->sync($business);

        foreach ($business->sites as $site) {
            $site->meta = array_merge((array) $site->meta, ['stale' => true]);
            $site->save();
        }

        return response()->json(Present::bundle($business->refresh()));
    }

    /** Pull contact details out of pasted Google Business text without inventing any. */
    private function captureGoogleDetails(Business $business, string $answer): void
    {
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $answer, $m)) {
            $this->facts->choose($business, 'email', $m[0]);
        }

        if (preg_match('/[+\d][\d\s().\-]{7,}/', $answer, $m)) {
            $this->facts->choose($business, 'phone', trim($m[0]));
        }

        foreach (preg_split('/\n+/', $answer) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^(mon|tue|wed|thu|fri|sat|sun)/i', $line)) {
                $this->facts->record($business, null, [[
                    'field' => 'hours', 'value' => $line, 'quote' => 'From your Google listing notes', 'confidence' => 1.0,
                ]], 'user');
            }
            if (preg_match('/\b(street|road|rd\.|avenue|ave\.|lane|close|unit|suite)\b/i', $line)) {
                $this->facts->choose($business, 'address', $line);
            }
        }
    }
}
