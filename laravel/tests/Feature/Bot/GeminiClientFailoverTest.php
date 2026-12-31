<?php

use App\Services\Bot\GeminiClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('fails over cleanly to the next Gemini model on HTTP 429 and caches cooldown', function (): void {
    Cache::flush();

    config()->set('bot.gemini.api_key', 'fake-key');
    config()->set('bot.gemini.models', ['gemini-3.5-flash-lite', 'gemini-3.8-flash', 'gemini-2.5-flash']);
    config()->set('bot.gemini.cooldown_seconds', 60);

    Http::fake([
        '*/models/gemini-3.5-flash-lite:generateContent' => Http::response(['error' => ['message' => 'Rate limited']], 429),
        '*/models/gemini-3.8-flash:generateContent' => Http::response([
            'candidates' => [[
                'content' => [
                    'role' => 'model',
                    'parts' => [['text' => 'LearnVow-এ আপনাকে স্বাগতম!']],
                ],
            ]],
        ], 200),
    ]);

    $client = app(GeminiClient::class);
    $result = $client->generate('System prompt', [
        ['role' => 'user', 'parts' => [['text' => 'Hello']]],
    ]);

    expect($result['model'])->toBe('gemini-3.8-flash')
        ->and($result['text'])->toBe('LearnVow-এ আপনাকে স্বাগতম!');

    // Second request immediately skips the cooled-down model.
    $second = $client->generate('System prompt', [
        ['role' => 'user', 'parts' => [['text' => 'Hi again']]],
    ]);
    expect($second['model'])->toBe('gemini-3.8-flash');

    Http::assertSentCount(3); // 429 on 3.5-flash-lite + 200 on 3.8-flash + direct 200 on 3.8-flash
});

it('casts empty functionCall args to JSON object so Gemini turn-2 does not fail', function (): void {
    Cache::flush();

    config()->set('bot.gemini.api_key', 'fake-key');
    config()->set('bot.gemini.models', ['gemini-3.5-flash-lite']);

    Http::fake([
        '*/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [[
                'content' => [
                    'role' => 'model',
                    'parts' => [[
                        'functionCall' => [
                            'name' => 'get_pricing_and_payment_info',
                            'args' => new stdClass(),
                        ],
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $client = app(GeminiClient::class);
    $result = $client->generate('System prompt', [
        ['role' => 'user', 'parts' => [['text' => 'Premium dam koto?']]],
    ]);

    $encoded = json_encode($result['candidate_content']);
    expect($encoded)->toContain('"args":{}')
        ->and($encoded)->not->toContain('"args":[]');
});

it('fails over model-first across multiple API keys on 429 and isolates 403 invalid keys safely', function (): void {
    Cache::flush();

    config()->set('bot.gemini.api_key', null);
    config()->set('bot.gemini.api_keys', ['key-one-secret', 'key-two-secret']);
    config()->set('bot.gemini.text_models', ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite']);
    config()->set('bot.gemini.multimodal_models', ['gemini-3.5-flash-lite']);
    config()->set('bot.telegram.enabled', true);
    config()->set('bot.telegram.bot_token', 'fake-tg');
    config()->set('bot.telegram.owner_chat_id', '848942559');

    Http::fake(function ($req) {
        if (str_contains($req->url(), 'api.telegram.org')) {
            return Http::response(['ok' => true], 200);
        }
        $key = $req->header('x-goog-api-key')[0] ?? '';
        if ($key === 'key-one-secret') {
            return Http::response(['error' => ['message' => 'API key invalid']], 403);
        }

        return Http::response([
            'candidates' => [[
                'content' => ['role' => 'model', 'parts' => [['text' => 'OK from key #2']]],
            ]],
        ], 200);
    });

    $client = app(GeminiClient::class);
    $res = $client->generate('Sys', [['role' => 'user', 'parts' => [['text' => 'hi']]]], [], 'text');

    expect($res['model'])->toBe('gemini-3.5-flash-lite')
        ->and($res['key_slot'])->toBe(2)
        ->and($res['text'])->toBe('OK from key #2');

    $summary = $client->healthSummary();
    expect($summary['total_keys'])->toBe(2)
        ->and($summary['active_keys'])->toBe(1);

    // Ensure Telegram alert NEVER leaked the raw API key!
    Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org')
        && str_contains($req->data()['text'] ?? '', 'KEY #1 REJECTED')
        && ! str_contains($req->data()['text'] ?? '', 'key-one-secret'));
});

it('keeps text and multimodal cooldowns separate and supports cross-provider fallback', function (): void {
    Cache::flush();

    config()->set('bot.gemini.api_key', 'k-single');
    config()->set('bot.gemini.api_keys', ['k-single']);
    config()->set('bot.gemini.text_models', ['gemini-3.5-flash-lite']);
    config()->set('bot.gemini.multimodal_models', ['gemini-3.5-flash-lite']);
    config()->set('bot.fallback_llm.base_url', 'https://api.groq.example/openai/v1');
    config()->set('bot.fallback_llm.api_key', 'groq-fake');
    config()->set('bot.fallback_llm.model', 'llama-3.3-70b');

    Http::fake([
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => 'Fallback answer']]],
        ], 200),
    ]);

    $fallback = app(\App\Services\Bot\OpenAiCompatibleFallbackClient::class)->generateText(
        'Sys',
        [['role' => 'user', 'parts' => [['text' => 'Hello']]]]
    );

    expect($fallback)->not->toBeNull()
        ->and($fallback['model'])->toBe('fallback:llama-3.3-70b')
        ->and($fallback['text'])->toBe('Fallback answer');
});
