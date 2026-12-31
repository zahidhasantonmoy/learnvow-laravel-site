<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Gemini REST API client with:
 * - Model-first Multi-Key failover pool (Key #1 -> Key #2 -> Key #3 per model)
 * - Workload-aware model routing ('text' vs 'multimodal')
 * - Per-(workload, keyHash, model) cooldown caching
 * - 401/403 invalid-key isolation + Telegram alert (NEVER logs raw API keys!)
 */
class GeminiClient
{
    /**
     * @param  list<array<string, mixed>>  $contents
     * @param  list<array<string, mixed>>  $functionDeclarations
     * @return array{
     *     model: string,
     *     key_slot: int,
     *     candidate_content: array<string, mixed>,
     *     text: ?string,
     *     function_calls: list<array{name: string, args: array<string, mixed>, id?: string}>
     * }
     */
    public function generate(
        string $systemPrompt,
        array $contents,
        array $functionDeclarations = [],
        string $workload = 'text'
    ): array {
        $keys = $this->resolvedApiKeys();
        if ($keys === []) {
            throw new RuntimeException('GEMINI_API_KEY / GEMINI_API_KEYS is not configured.');
        }

        $workload = $workload === 'multimodal' ? 'multimodal' : 'text';
        $baseUrl = rtrim((string) config('bot.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $models = $this->resolvedModels($workload);
        $timeout = max(5, (int) config('bot.gemini.timeout_seconds', 15));
        $cooldown = max(10, (int) config('bot.gemini.cooldown_seconds', 60));

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => (float) config('bot.gemini.temperature', 0.30),
                'maxOutputTokens' => (int) config('bot.gemini.max_output_tokens', 450),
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

        // Build ordered (model, keyIndex, key, keyHash) slots — Model-First so we always prefer the fastest/best model!
        $allSlots = [];
        $availableSlots = [];

        foreach ($models as $model) {
            foreach ($keys as $idx => $key) {
                $slotNum = $idx + 1;
                $keyHash = substr(hash('sha256', $key), 0, 8);
                if (Cache::has($this->badKeyCacheKey($keyHash))) {
                    continue;
                }
                $slot = ['model' => $model, 'slot' => $slotNum, 'key' => $key, 'hash' => $keyHash];
                $allSlots[] = $slot;
                if (! Cache::has($this->cooldownKey($workload, $keyHash, $model))) {
                    $availableSlots[] = $slot;
                }
            }
        }

        $attemptList = $availableSlots !== [] ? $availableSlots : $allSlots;
        if ($attemptList === []) {
            throw new RuntimeException('All configured Gemini API keys are currently marked invalid.');
        }

        $errors = [];

        foreach ($attemptList as $slot) {
            $model = $slot['model'];
            $slotNum = $slot['slot'];
            $key = $slot['key'];
            $keyHash = $slot['hash'];
            $url = "{$baseUrl}/models/{$model}:generateContent";

            // Skip key if marked bad earlier in this same loop
            if (Cache::has($this->badKeyCacheKey($keyHash))) {
                continue;
            }

            try {
                $response = Http::timeout($timeout)
                    ->withHeader('x-goog-api-key', $key)
                    ->post($url, $payload);

                $status = $response->status();

                if ($status === 401 || $status === 403) {
                    Cache::put($this->badKeyCacheKey($keyHash), true, now()->addHour());
                    $errors[] = "{$model}[key#{$slotNum}]: HTTP {$status}";
                    Log::warning('Gemini API key rejected (invalid/unauthorized), isolating key', [
                        'key_slot' => $slotNum,
                        'status' => $status,
                    ]);
                    app(TelegramAlertService::class)->notifySystemAlert(
                        "gemini_bad_key_{$keyHash}",
                        "GEMINI KEY #{$slotNum} REJECTED (HTTP {$status})",
                        "Key slot #{$slotNum} was isolated for 1 hour. Other keys continue serving automatically.",
                        60
                    );

                    continue;
                }

                if ($status === 429 || $status === 503 || $status === 500) {
                    Cache::put($this->cooldownKey($workload, $keyHash, $model), true, now()->addSeconds($cooldown));
                    $errors[] = "{$model}[key#{$slotNum}]: HTTP {$status}";
                    Log::warning('Gemini slot rate-limited/unavailable, failing over', [
                        'workload' => $workload,
                        'model' => $model,
                        'key_slot' => $slotNum,
                        'status' => $status,
                    ]);

                    continue;
                }

                if ($status === 404 || $status === 400) {
                    Cache::put($this->cooldownKey($workload, $keyHash, $model), true, now()->addSeconds($cooldown * 10));
                    $errors[] = "{$model}[key#{$slotNum}]: HTTP {$status} ".mb_substr($response->body(), 0, 140);
                    Log::warning('Gemini slot rejected request, failing over', [
                        'workload' => $workload,
                        'model' => $model,
                        'key_slot' => $slotNum,
                        'status' => $status,
                    ]);

                    continue;
                }

                if (! $response->successful()) {
                    $errors[] = "{$model}[key#{$slotNum}]: HTTP {$status}";

                    continue;
                }

                $data = $response->json();
                $candidateContent = $data['candidates'][0]['content'] ?? null;

                if (! is_array($candidateContent) || ! isset($candidateContent['parts']) || ! is_array($candidateContent['parts'])) {
                    $errors[] = "{$model}[key#{$slotNum}]: empty candidate content";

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
                    'key_slot' => $slotNum,
                    'candidate_content' => $candidateContent,
                    'text' => $textParts !== [] ? trim(implode("\n", $textParts)) : null,
                    'function_calls' => $functionCalls,
                ];
            } catch (Throwable $e) {
                Cache::put($this->cooldownKey($workload, $keyHash, $model), true, now()->addSeconds($cooldown));
                $errors[] = "{$model}[key#{$slotNum}]: {$e->getMessage()}";
                Log::warning('Gemini slot exception, failing over', [
                    'workload' => $workload,
                    'model' => $model,
                    'key_slot' => $slotNum,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException('All Gemini key/model slots failed: '.implode(' | ', $errors));
    }

    /**
     * Safe health summary for Telegram /status (never exposes raw keys!).
     *
     * @return array{total_keys: int, active_keys: int, text_cooldowns: int, multimodal_cooldowns: int, models_count: int}
     */
    public function healthSummary(): array
    {
        $keys = $this->resolvedApiKeys();
        $textModels = $this->resolvedModels('text');
        $mediaModels = $this->resolvedModels('multimodal');

        $activeKeys = 0;
        $textCooldowns = 0;
        $mediaCooldowns = 0;

        foreach ($keys as $key) {
            $hash = substr(hash('sha256', $key), 0, 8);
            if (! Cache::has($this->badKeyCacheKey($hash))) {
                $activeKeys++;
            }
            foreach ($textModels as $m) {
                if (Cache::has($this->cooldownKey('text', $hash, $m))) {
                    $textCooldowns++;
                }
            }
            foreach ($mediaModels as $m) {
                if (Cache::has($this->cooldownKey('multimodal', $hash, $m))) {
                    $mediaCooldowns++;
                }
            }
        }

        return [
            'total_keys' => count($keys),
            'active_keys' => $activeKeys,
            'text_cooldowns' => $textCooldowns,
            'multimodal_cooldowns' => $mediaCooldowns,
            'models_count' => count($textModels),
        ];
    }

    /**
     * @return list<string>
     */
    public function resolvedApiKeys(): array
    {
        $configured = (array) config('bot.gemini.api_keys', []);
        $single = trim((string) config('bot.gemini.api_key', ''));

        $merged = array_merge($configured, $single !== '' ? [$single] : []);
        $clean = [];
        foreach ($merged as $k) {
            $val = trim((string) $k);
            if ($val !== '' && ! in_array($val, $clean, true)) {
                $clean[] = $val;
            }
        }

        return $clean;
    }

    /**
     * @return list<string>
     */
    private function resolvedModels(string $workload): array
    {
        $key = $workload === 'multimodal' ? 'bot.gemini.multimodal_models' : 'bot.gemini.text_models';
        $list = array_values(array_filter(array_map('trim', (array) config($key, []))));

        if ($list === []) {
            $list = array_values(array_filter(array_map('trim', (array) config('bot.gemini.models', ['gemini-3.5-flash-lite']))));
        }

        // Preserve any explicit config()->set('bot.gemini.models', ...) override when text_models wasn't explicitly changed
        $defaultModels = ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemini-flash-lite-latest', 'gemini-3.1-flash-lite-preview', 'gemini-3-flash-preview', 'gemini-3.8-flash'];
        $explicitModels = (array) config('bot.gemini.models', []);
        if ($explicitModels !== [] && $explicitModels !== $defaultModels && $list === $defaultModels) {
            return array_values(array_filter(array_map('trim', $explicitModels)));
        }

        return $list;
    }

    private function cooldownKey(string $workload, string $keyHash, string $model): string
    {
        return 'bot:gemini:cd:'.$workload.':'.$keyHash.':'.preg_replace('/[^a-zA-Z0-9_.\-]/', '_', $model);
    }

    private function badKeyCacheKey(string $keyHash): string
    {
        return 'bot:gemini:badkey:'.$keyHash;
    }
}
