<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Gemini REST API client with automatic multi-model free-tier failover and 60s cooldown caching.
 */
class GeminiClient
{
    /**
     * @param  list<array<string, mixed>>  $contents
     * @param  list<array<string, mixed>>  $functionDeclarations
     * @return array{
     *     model: string,
     *     candidate_content: array<string, mixed>,
     *     text: ?string,
     *     function_calls: list<array{name: string, args: array<string, mixed>}>
     * }
     */
    public function generate(
        string $systemPrompt,
        array $contents,
        array $functionDeclarations = []
    ): array {
        $apiKey = (string) config('bot.gemini.api_key', '');
        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $baseUrl = rtrim((string) config('bot.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $models = (array) config('bot.gemini.models', ['gemini-3.5-flash-lite', 'gemini-2.5-flash']);
        $timeout = max(5, (int) config('bot.gemini.timeout_seconds', 25));
        $cooldown = max(10, (int) config('bot.gemini.cooldown_seconds', 60));

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => (float) config('bot.gemini.temperature', 0.35),
                'maxOutputTokens' => (int) config('bot.gemini.max_output_tokens', 900),
            ],
        ];

        if ($functionDeclarations !== []) {
            $payload['tools'] = [
                ['function_declarations' => $functionDeclarations],
            ];
            $payload['tool_config'] = [
                'function_calling_config' => ['mode' => 'AUTO'],
            ];
        }

        $errors = [];

        // First try models NOT in cooldown; if every model is in cooldown, try all of them as last resort.
        $available = array_values(array_filter(
            $models,
            fn (string $m): bool => ! Cache::has($this->cooldownKey($m))
        ));
        $attemptList = $available !== [] ? $available : $models;

        foreach ($attemptList as $model) {
            $url = "{$baseUrl}/models/{$model}:generateContent";

            try {
                $response = Http::timeout($timeout)
                    ->withHeader('x-goog-api-key', $apiKey)
                    ->post($url, $payload);

                if ($response->status() === 429 || $response->status() === 503 || $response->status() === 500) {
                    Cache::put($this->cooldownKey($model), true, now()->addSeconds($cooldown));
                    $errors[] = "{$model}: HTTP {$response->status()}";
                    Log::warning('Gemini model rate-limited/unavailable, failing over', [
                        'model' => $model,
                        'status' => $response->status(),
                    ]);

                    continue;
                }

                if ($response->status() === 404 || $response->status() === 400) {
                    // Model retired or incompatible with a specific param; cache longer and fail over.
                    Cache::put($this->cooldownKey($model), true, now()->addSeconds($cooldown * 10));
                    $errors[] = "{$model}: HTTP {$response->status()} ".mb_substr($response->body(), 0, 180);
                    Log::warning('Gemini model rejected request, failing over', [
                        'model' => $model,
                        'status' => $response->status(),
                        'body' => mb_substr($response->body(), 0, 300),
                    ]);

                    continue;
                }

                if (! $response->successful()) {
                    $errors[] = "{$model}: HTTP {$response->status()}";

                    continue;
                }

                $data = $response->json();
                $candidateContent = $data['candidates'][0]['content'] ?? null;

                if (! is_array($candidateContent) || ! isset($candidateContent['parts']) || ! is_array($candidateContent['parts'])) {
                    $errors[] = "{$model}: empty candidate content";

                    continue;
                }

                $textParts = [];
                $functionCalls = [];

                foreach ($candidateContent['parts'] as &$part) {
                    if (isset($part['text']) && is_string($part['text'])) {
                        $textParts[] = $part['text'];
                    }
                    if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                        $name = (string) ($part['functionCall']['name'] ?? '');
                        $args = is_array($part['functionCall']['args'] ?? null) ? $part['functionCall']['args'] : [];
                        // Ensure empty args encodes back to JSON object {} rather than array [] (Gemini proto requirement).
                        if ($args === []) {
                            $part['functionCall']['args'] = (object) [];
                        }
                        if ($name !== '') {
                            $call = ['name' => $name, 'args' => $args];
                            if (! empty($part['functionCall']['id'])) {
                                $call['id'] = (string) $part['functionCall']['id'];
                            }
                            $functionCalls[] = $call;
                        }
                    }
                }
                unset($part);

                return [
                    'model' => $model,
                    'candidate_content' => $candidateContent,
                    'text' => $textParts !== [] ? trim(implode("\n", $textParts)) : null,
                    'function_calls' => $functionCalls,
                ];
            } catch (Throwable $e) {
                Cache::put($this->cooldownKey($model), true, now()->addSeconds($cooldown));
                $errors[] = "{$model}: {$e->getMessage()}";
                Log::warning('Gemini model exception, failing over', [
                    'model' => $model,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException('All Gemini models failed: '.implode(' | ', $errors));
    }

    private function cooldownKey(string $model): string
    {
        return 'bot:gemini:cooldown:'.preg_replace('/[^a-zA-Z0-9_.\-]/', '_', $model);
    }
}
