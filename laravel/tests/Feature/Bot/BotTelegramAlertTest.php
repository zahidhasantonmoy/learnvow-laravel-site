<?php

use App\Models\BotConversation;
use App\Models\BotMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('bot.meta.page_access_token', 'fake-page-token');
    config()->set('bot.telegram.enabled', true);
    config()->set('bot.telegram.bot_token', 'fake-tg-token');
    config()->set('bot.telegram.owner_chat_id', '848942559');
    config()->set('bot.telegram.webhook_secret', 'tg-secret-123');
});

it('rejects invalid telegram webhook secret and ignores non-owner chat IDs', function (): void {
    Http::fake();

    $this->postJson('/api/v1/webhooks/telegram', ['message' => ['chat' => ['id' => 848942559], 'text' => '/status']], [
        'X-Telegram-Bot-Api-Secret-Token' => 'wrong',
    ])->assertForbidden();

    $this->postJson('/api/v1/webhooks/telegram', ['message' => ['chat' => ['id' => 999999], 'text' => '/bot off']], [
        'X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123',
    ])->assertOk()->assertJson(['status' => 'ignored']);

    Http::assertNothingSent();
});

it('allows owner on Telegram to reply straight to Messenger customer and resume bot via inline button', function (): void {
    config()->set('bot.meta.use_handover_protocol', true);
    Http::fake([
        '*/me/messages*' => Http::response(['message_id' => 'm_owner_1'], 200),
        '*/me/take_thread_control*' => Http::response(['success' => true], 200),
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_TG_1',
        'mode' => BotConversation::MODE_HUMAN_HANDOFF,
        'last_user_message_at' => now(),
    ]);

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => [
            'chat' => ['id' => 848942559],
            'text' => "/reply {$conv->id} আমি নিজে দেখছি স্যার, ২ মিনিট অপেক্ষা করুন।",
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    expect(BotMessage::query()->where('sender_type', BotMessage::SENDER_HUMAN_AGENT)->count())->toBe(1);
    Http::assertSent(fn ($req) => str_contains($req->url(), '/me/messages'));

    // Click inline button "Resume Bot"
    $this->postJson('/api/v1/webhooks/telegram', [
        'callback_query' => [
            'id' => 'cb_1',
            'data' => "resume:{$conv->id}",
            'message' => ['chat' => ['id' => 848942559]],
        ],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    expect($conv->fresh()->mode)->toBe(BotConversation::MODE_BOT_ACTIVE);
    Http::assertSent(fn ($req) => str_contains($req->url(), 'take_thread_control'));
});

it('allows owner to toggle bot kill switch and check /status via Telegram', function (): void {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => ['chat' => ['id' => 848942559], 'text' => '/bot off'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => ['chat' => ['id' => 848942559], 'text' => '/status'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'PAUSED'));
    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'LearnVow Bot Status'));
});

it('serves /recent and /history commands with customer names to owner on Telegram', function (): void {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_HIST_1',
        'customer_name' => 'Karim Ahmed',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);
    BotMessage::query()->create([
        'bot_conversation_id' => $conv->id,
        'direction' => BotMessage::DIRECTION_IN,
        'sender_type' => BotMessage::SENDER_CUSTOMER,
        'body' => 'আমার অর্ডার চেক করতে চাই',
        'created_at' => now(),
    ]);

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => ['chat' => ['id' => 848942559], 'text' => '/recent'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => ['chat' => ['id' => 848942559], 'text' => "/history {$conv->id}"],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'Karim Ahmed'));
    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'আমার অর্ডার চেক করতে চাই'));
});

it('serves /handoffs and /search commands and wraps /reply with take/pass thread control', function (): void {
    config()->set('bot.meta.use_handover_protocol', true);
    $calls = [];
    Http::fake(function ($req) use (&$calls) {
        if (str_contains($req->url(), 'take_thread_control')) {
            $calls[] = 'take';
        } elseif (str_contains($req->url(), '/me/messages')) {
            $calls[] = 'send';
        } elseif (str_contains($req->url(), 'pass_thread_control')) {
            $calls[] = 'pass';
        }

        return Http::response(['ok' => true, 'success' => true, 'message_id' => 'm_1'], 200);
    });

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_HO_SEARCH',
        'customer_name' => 'Zahid Hasan Tonmoy',
        'mode' => BotConversation::MODE_HUMAN_HANDOFF,
        'handoff_at' => now(),
        'handoff_reason' => 'Customer requested human support',
        'meta' => ['fb_inbox_url' => 'https://www.facebook.com/734990249697122/inbox/1567654506430688/?section=messages'],
        'last_user_message_at' => now(),
    ]);

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => ['chat' => ['id' => 848942559], 'text' => '/handoffs'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => ['chat' => ['id' => 848942559], 'text' => '/search Zahid'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    $this->postJson('/api/v1/webhooks/telegram', [
        'message' => ['chat' => ['id' => 848942559], 'text' => "/reply {$conv->id} জি ভাইয়া, আমি দেখছি।"],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'])->assertOk();

    expect($calls)->toBe(['take', 'send', 'pass']);
    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'Pending Human Handoffs'));
    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'Search Results for'));
});

it('lets a paused customer self-resume via RESUME_BOT postback', function (): void {
    config()->set('bot.meta.app_secret', 'test-secret');
    config()->set('bot.meta.use_handover_protocol', true);
    Http::fake([
        '*/me/take_thread_control*' => Http::response(['success' => true], 200),
        '*/me/messages*' => Http::response(['message_id' => 'm_res'], 200),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_SELF_RES',
        'mode' => BotConversation::MODE_HUMAN_HANDOFF,
        'handoff_at' => now(),
        'handoff_reason' => 'Customer requested human support',
        'last_user_message_at' => now(),
    ]);

    $body = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => '734990249697122',
            'messaging' => [[
                'sender' => ['id' => 'PSID_SELF_RES'],
                'postback' => ['title' => 'বট আবার চালু করুন', 'payload' => 'RESUME_BOT'],
            ]],
        ]],
    ]);
    $sig = 'sha256='.hash_hmac('sha256', $body, 'test-secret');

    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $body)->assertOk();

    expect($conv->fresh()->mode)->toBe(BotConversation::MODE_BOT_ACTIVE);
    Http::assertSent(fn ($req) => str_contains($req->url(), 'take_thread_control'));
    Http::assertSent(fn ($req) => str_contains($req->url(), '/me/messages'));
});

it('skips Meta pass_thread_control by default and forwards handoff follow-ups to Telegram', function (): void {
    config()->set('bot.meta.app_secret', 'test-secret');
    config()->set('bot.meta.use_handover_protocol', false);

    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_NO_LOCK',
        'customer_name' => 'Zahid Hasan Tonmoy',
        'mode' => BotConversation::MODE_HUMAN_HANDOFF,
        'handoff_at' => now(),
        'last_user_message_at' => now(),
    ]);

    // Verify passThreadControlToInbox makes zero HTTP calls when disabled
    expect(app(\App\Services\Bot\MetaMessengerClient::class)->passThreadControlToInbox('PSID_NO_LOCK', 'test'))->toBeTrue();
    Http::assertNotSent(fn ($req) => str_contains($req->url(), 'pass_thread_control'));

    $body = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => '734990249697122',
            'messaging' => [[
                'sender' => ['id' => 'PSID_NO_LOCK'],
                'message' => ['mid' => 'm_followup_1', 'text' => 'হ্যালো, কেউ আছেন?'],
            ]],
        ]],
    ]);
    $sig = 'sha256='.hash_hmac('sha256', $body, 'test-secret');

    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $body)->assertOk();

    Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org')
        && str_contains($req->data()['text'] ?? '', 'NEW FOLLOW-UP')
        && str_contains($req->data()['text'] ?? '', 'হ্যালো, কেউ আছেন?'));
});
