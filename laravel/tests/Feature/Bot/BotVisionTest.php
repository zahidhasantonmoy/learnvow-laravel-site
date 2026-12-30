<?php

use App\Jobs\ProcessBotMessageJob;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Services\Bot\BotMediaFetcher;
use App\Services\Bot\BotOrchestratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('bot.enabled', true);
    config()->set('bot.limits.debounce_seconds', 0);
    config()->set('bot.gemini.api_key', 'fake-gemini-key');
    config()->set('bot.gemini.models', ['gemini-3.5-flash-lite']);
    config()->set('bot.meta.app_id', '1159185553667258');
    config()->set('bot.meta.app_secret', 'vision-secret');
    config()->set('bot.meta.page_access_token', 'fake-page-token');
    config()->set('bot.meta.require_signature', true);
    config()->set('bot.whatsapp.enabled', true);
    config()->set('bot.whatsapp.access_token', 'fake-wa-token');
});

it('stores Messenger image attachment with caption and dispatches bot job', function (): void {
    Bus::fake();

    $payload = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => '734990249697122',
            'messaging' => [[
                'sender' => ['id' => 'PSID_IMG_1'],
                'recipient' => ['id' => '734990249697122'],
                'message' => [
                    'mid' => 'm_img_001',
                    'text' => 'এই বইটা আপনাদের কাছে আছে?',
                    'attachments' => [[
                        'type' => 'image',
                        'payload' => ['url' => 'https://scontent.xx.fbcdn.net/v/t1/sample_book.jpg'],
                    ]],
                ],
            ]],
        ]],
    ]);

    $sig = 'sha256='.hash_hmac('sha256', $payload, 'vision-secret');
    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $payload)->assertOk();

    $msg = BotMessage::query()->where('external_message_id', 'm_img_001')->first();
    expect($msg)->not->toBeNull()
        ->and($msg->attachments)->toBeArray()
        ->and($msg->attachments[0]['type'])->toBe('image')
        ->and($msg->attachments[0]['url'])->toContain('fbcdn.net');

    Bus::assertDispatchedAfterResponse(ProcessBotMessageJob::class, 1);
});

it('blocks non-Meta SSRF hosts and non-image MIME types in BotMediaFetcher', function (): void {
    Http::fake([
        'https://scontent.xx.fbcdn.net/valid.png' => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='), 200, ['Content-Type' => 'image/png']),
        'https://scontent.xx.fbcdn.net/bad.html' => Http::response('<html>not image</html>', 200, ['Content-Type' => 'text/html']),
    ]);

    $fetcher = app(BotMediaFetcher::class);

    // Rejects SSRF hosts
    expect($fetcher->isAllowedUrl('http://127.0.0.1/secret'))->toBeFalse()
        ->and($fetcher->isAllowedUrl('https://evil.example.com/pic.jpg'))->toBeFalse()
        ->and($fetcher->fetchAsInlineData('messenger', ['type' => 'image', 'url' => 'https://evil.example.com/pic.jpg']))->toBeNull();

    // Rejects non-image MIME
    expect($fetcher->fetchAsInlineData('messenger', ['type' => 'image', 'url' => 'https://scontent.xx.fbcdn.net/bad.html']))->toBeNull();

    // Accepts valid Meta CDN PNG
    $ok = $fetcher->fetchAsInlineData('messenger', ['type' => 'image', 'url' => 'https://scontent.xx.fbcdn.net/valid.png']);
    expect($ok)->not->toBeNull()
        ->and($ok['mime_type'])->toBe('image/png')
        ->and($ok['data'])->not->toBeEmpty();
});

it('sends inline_data image part to Gemini during multimodal conversation turn', function (): void {
    $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

    Http::fake([
        'https://scontent.xx.fbcdn.net/book.png' => Http::response($tinyPng, 200, ['Content-Type' => 'image/png']),
        '*/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [[
                'content' => [
                    'role' => 'model',
                    'parts' => [['text' => 'আমি বইটির ছবি দেখেছি, এখন খুঁজে জানাচ্ছি।']],
                ],
            ]],
        ], 200),
        '*/me/messages*' => Http::response(['message_id' => 'm_out_1'], 200),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_VISION_1',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);
    $inMsg = BotMessage::query()->create([
        'bot_conversation_id' => $conv->id,
        'external_message_id' => 'm_in_vision_1',
        'direction' => BotMessage::DIRECTION_IN,
        'sender_type' => BotMessage::SENDER_CUSTOMER,
        'body' => 'এই বইটা আছে?',
        'attachments' => [['type' => 'image', 'url' => 'https://scontent.xx.fbcdn.net/book.png']],
        'created_at' => now(),
    ]);

    app(BotOrchestratorService::class)->handleIncomingMessage($conv->id, $inMsg->id);

    Http::assertSent(function ($req): bool {
        if (! str_contains($req->url(), 'generateContent')) {
            return false;
        }
        $parts = $req->data()['contents'][0]['parts'] ?? [];

        return count($parts) === 2
            && isset($parts[1]['inline_data']['mime_type'])
            && $parts[1]['inline_data']['mime_type'] === 'image/png';
    });
});

it('extracts Messenger audio attachment and normalizes video/mp4 voice clips to audio/mp4', function (): void {
    Bus::fake();
    config()->set('bot.limits.debounce_seconds', 0);

    $payload = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => '734990249697122',
            'messaging' => [[
                'sender' => ['id' => 'PSID_AUD_1'],
                'recipient' => ['id' => '734990249697122'],
                'message' => [
                    'mid' => 'm_audio_001',
                    'attachments' => [[
                        'type' => 'audio',
                        'payload' => ['url' => 'https://cdn.fbsbx.com/v/t59.3654-21/audioclip-123.mp4'],
                    ]],
                ],
            ]],
        ]],
    ]);

    $sig = 'sha256='.hash_hmac('sha256', $payload, 'vision-secret');
    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $payload)->assertOk();

    $msg = BotMessage::query()->where('external_message_id', 'm_audio_001')->first();
    expect($msg)->not->toBeNull()
        ->and($msg->body)->toBe('[Customer sent a voice message]')
        ->and($msg->attachments[0]['type'])->toBe('audio');

    Http::fake([
        'https://cdn.fbsbx.com/v/t59.3654-21/audioclip-123.mp4' => Http::response('FAKE_MP4_AUDIO_BYTES', 200, ['Content-Type' => 'video/mp4']),
    ]);

    $audio = app(BotMediaFetcher::class)->fetchAsInlineData('messenger', $msg->attachments[0]);
    expect($audio)->not->toBeNull()
        ->and($audio['mime_type'])->toBe('audio/mp4');
});
