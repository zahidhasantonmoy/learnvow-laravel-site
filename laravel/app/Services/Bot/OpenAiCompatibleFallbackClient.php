<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Optional cross-provider fallback client for any OpenAI-compatible chat endpoint
 * (Groq, OpenRouter, Cloudflare Workers AI). Safely no-ops until configured in .env.
 */
class OpenAiCompatibleFallbackClient
{
    public function isConfigured(): bool
    {
        return trim((string) config('bot.fallback_llm.base_url', '')) !== ''
            && trim((string) config('bot.fallback_llm.api_key', '')) !== ''
            && trim((string) config('bot.fallback_llm.model', '')) !== '';
    }

    /**
     * @param  list<array<string, mixed>>  $geminiContents
     */
    public function generateText(string $systemPrompt, array $geminiContents): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $baseUrl = rtrim((string) config('bot.fallback_llm.base_url'), '/');
        $apiKey = (string) config('bot.fallback_llm.api_key');
        $model = (string) config('bot.fallback_llm.model');
        $timeout = max(5, (int) config('bot.fallback_llm.timeout_seconds', 15));

        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($geminiContents as $turn) {
            $role = ($turn['role'] ?? 'user') === 'model' ? 'assistant' : 'user';
            $texts = [];
            foreach ((array) ($turn['parts'] ?? []) as $part) {
                if (! empty($part['text']) && is_string($part['text'])) {
                    $texts[] = $part['text'];
                }
            }
            if ($texts !== []) {
                $messages[] = ['role' => $role, 'content' => implode("\n", $texts)];
            }
        }

        try {
            $resp = Http::timeout($timeout)
                ->withToken($apiKey)
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => 0.3,
                    'max_tokens' => 400,
                ]);

            if (! $resp->successful()) {
                Log::warning('Fallback LLM failed', ['status' => $resp->status(), 'model' => $model]);

                return null;
            }

            $text = trim((string) ($resp->json('choices.0.message.content') ?? ''));
            if ($text === '') {
                return null;
            }

            return [
                'model' => 'fallback:'.$model,
                'text' => $text,
            ];
        } catch (Throwable $e) {
            Log::warning('Fallback LLM exception', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
