<?php

use App\Jobs\ProcessBotMessageJob;
use App\Models\BotConversation;
use App\Models\BotMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('bot.enabled', true);
    config()->set('bot.whatsapp.enabled', true);
    config()->set('bot.whatsapp.verify_token', 'wa-verify-xyz');
    config()->set('bot.whatsapp.phone_number_id', '1234567890');
    config()->set('bot.meta.app_secret', 'test-app-secret-wa');
    config()->set('bot.meta.require_signature', true);
});

it('verifies WhatsApp webhook handshake and rejects invalid token', function (): void {
    $this->get('/api/v1/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=wa-verify-xyz&hub_challenge=WA_OK')
        ->assertOk()
        ->assertSee('WA_OK');

    $this->get('/api/v1/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=bad&hub_challenge=NO')
        ->assertForbidden();
});

it('handles valid WhatsApp inbound message through the shared bot job', function (): void {
    Bus::fake();

    $payload = json_encode([
        'object' => 'whatsapp_business_account',
        'entry' => [[
            'changes' => [[
                'value' => [
                    'metadata' => ['phone_number_id' => '1234567890'],
                    'contacts' => [['wa_id' => '8801711223344', 'profile' => ['name' => 'Rahim']]],
                    'messages' => [[
                        'from' => '8801711223344',
                        'id' => 'wamid.test.001',
                        'type' => 'text',
                        'text' => ['body' => 'Premium subscription price koto?'],
                    ]],
                ],
            ]],
        ]],
    ]);

    $sig = 'sha256='.hash_hmac('sha256', $payload, 'test-app-secret-wa');

    $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $payload)->assertOk()->assertJson(['status' => 'ok']);

    $conv = BotConversation::query()->where('channel', BotConversation::CHANNEL_WHATSAPP)->first();
    expect($conv)->not->toBeNull()
        ->and($conv->customer_name)->toBe('Rahim')
        ->and(BotMessage::query()->where('external_message_id', 'wamid.test.001')->exists())->toBeTrue();

    Bus::assertDispatchedAfterResponse(ProcessBotMessageJob::class, 1);
});
