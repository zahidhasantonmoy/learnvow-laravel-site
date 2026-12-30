<?php

use App\Jobs\ProcessBotMessageJob;
use App\Models\BotConversation;
use App\Models\BotMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

function signMetaPayload(string $body, string $secret): string
{
    return 'sha256='.hash_hmac('sha256', $body, $secret);
}

beforeEach(function (): void {
    config()->set('bot.enabled', true);
    config()->set('bot.meta.app_id', '1159185553667258');
    config()->set('bot.meta.app_secret', 'test-app-secret-123');
    config()->set('bot.meta.verify_token', 'test-verify-token-xyz');
    config()->set('bot.meta.page_id', '734990249697122');
    config()->set('bot.meta.require_signature', true);
});

it('verifies Messenger webhook challenge handshake and rejects bad token', function (): void {
    $this->get('/api/v1/webhooks/messenger?hub_mode=subscribe&hub_verify_token=test-verify-token-xyz&hub_challenge=CHALLENGE_OK')
        ->assertOk()
        ->assertSee('CHALLENGE_OK');

    $this->get('/api/v1/webhooks/messenger?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=NO')
        ->assertForbidden();
});

it('rejects Messenger webhook POST with missing or invalid HMAC signature', function (): void {
    $payload = json_encode(['object' => 'page', 'entry' => []]);

    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload)
        ->assertForbidden();

    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256=deadbeef',
    ], $payload)->assertForbidden();
});

it('accepts valid Messenger message, deduplicates by mid, and dispatches job once', function (): void {
    Bus::fake();

    $payload = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => '734990249697122',
            'messaging' => [[
                'sender' => ['id' => 'PSID_USER_100'],
                'recipient' => ['id' => '734990249697122'],
                'message' => ['mid' => 'm_unique_100', 'text' => 'আমার অর্ডার স্ট্যাটাস কি?'],
            ]],
        ]],
    ]);

    $sig = signMetaPayload($payload, 'test-app-secret-123');

    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $payload)->assertOk()->assertJson(['status' => 'ok']);

    // Re-send exact same webhook delivery (idempotency check)
    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $payload)->assertOk();

    expect(BotConversation::query()->count())->toBe(1)
        ->and(BotMessage::query()->where('external_message_id', 'm_unique_100')->count())->toBe(1);

    Bus::assertDispatchedAfterResponse(ProcessBotMessageJob::class, 1);
});

it('auto-pauses bot into human_handoff when human agent replies via Page Inbox echo', function (): void {
    Bus::fake();

    $payload = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => '734990249697122',
            'messaging' => [[
                'sender' => ['id' => '734990249697122'],
                'recipient' => ['id' => 'PSID_USER_200'],
                'message' => [
                    'is_echo' => true,
                    'app_id' => '263902037430900',
                    'mid' => 'm_human_reply_1',
                    'text' => 'আমি হিউম্যান সাপোর্ট এজেন্ট বলছি, সাহায্য করছি।',
                ],
            ]],
        ]],
    ]);

    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => signMetaPayload($payload, 'test-app-secret-123'),
    ], $payload)->assertOk();

    $conv = BotConversation::query()->where('external_user_id', 'PSID_USER_200')->first();
    expect($conv)->not->toBeNull()
        ->and($conv->mode)->toBe(BotConversation::MODE_HUMAN_HANDOFF);

    Bus::assertNotDispatched(ProcessBotMessageJob::class);
});

it('serves public English and Bangla data deletion legal pages for Meta App Review', function (): void {
    $this->get('/en/legal/data-deletion')
        ->assertOk()
        ->assertSee('User Data Deletion Instructions');

    $this->get('/bn/legal/data-deletion')
        ->assertOk()
        ->assertSee('ডেটা মুছে ফেলার নির্দেশনা');
});
