<?php

namespace App\Services\AI;

use App\Models\AiRun;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiClient
{
    public function driver(): string
    {
        if (config('builder.ai.driver') === 'offline') {
            return 'offline';
        }

        return filled(config('builder.ai.key')) ? 'openai' : 'offline';
    }

    public function available(): bool
    {
        return $this->driver() !== 'offline';
    }

    public function model(): string
    {
        return (string) config('builder.ai.model');
    }

    /**
     * Ask for a JSON object and return it decoded.
     *
     * @throws AiUnavailable
     */
    public function json(string $system, string $user, string $kind, ?int $businessId = null, ?int $siteId = null, float $temperature = 0.2): array
    {
        if (! $this->available()) {
            throw new AiUnavailable('No AI key is configured.');
        }

        $started = microtime(true);

        try {
            $response = Http::withToken((string) config('builder.ai.key'))
                ->acceptJson()
                ->timeout(config('builder.ai.timeout'))
                ->post(rtrim((string) config('builder.ai.base_url'), '/').'/chat/completions', [
                    'model' => $this->model(),
                    'temperature' => $temperature,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                ]);
        } catch (Throwable $e) {
            $this->log($kind, 'failed', $businessId, $siteId, $e->getMessage(), $started);
            throw new AiUnavailable('The AI service did not respond: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            $message = 'The AI service returned HTTP '.$response->status().'.';
            $this->log($kind, 'failed', $businessId, $siteId, $message, $started);
            throw new AiUnavailable($message);
        }

        $content = $response->json('choices.0.message.content');
        $decoded = is_string($content) ? json_decode($content, true) : null;

        if (! is_array($decoded)) {
            $this->log($kind, 'failed', $businessId, $siteId, 'The AI response was not valid JSON.', $started);
            throw new AiUnavailable('The AI returned something we could not read.');
        }

        $this->log($kind, 'ok', $businessId, $siteId, null, $started, [
            'model' => $response->json('model'),
            'tokens' => $response->json('usage.total_tokens'),
        ]);

        return $decoded;
    }

    private function log(string $kind, string $status, ?int $businessId, ?int $siteId, ?string $error, float $started, array $meta = []): void
    {
        AiRun::create([
            'business_id' => $businessId,
            'site_id' => $siteId,
            'kind' => $kind,
            'driver' => $this->driver(),
            'status' => $status,
            'error' => $error ? mb_substr($error, 0, 1000) : null,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'meta' => $meta,
        ]);
    }
}
