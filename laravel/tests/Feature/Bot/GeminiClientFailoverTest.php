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
