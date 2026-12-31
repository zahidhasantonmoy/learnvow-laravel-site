<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BotConversation;
use App\Models\Category;
use App\Models\MetaCommentLog;
use App\Models\MetaPublishedPost;
use App\Models\User;
use App\Services\Bot\BookSocialPublisherService;
use App\Services\Bot\MetaConversionsApiService;
use App\Services\Bot\MetaMessengerClient;
use App\Services\Bot\MetaWhatsAppClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('bot.meta.page_id', '734990249697122');
    config()->set('bot.meta.page_access_token', 'fake-page-token');
    config()->set('bot.meta.app_secret', 'test-secret');
    config()->set('bot.telegram.enabled', true);
    config()->set('bot.telegram.bot_token', 'fake-tg-token');
    config()->set('bot.telegram.owner_chat_id', '848942559');
    config()->set('bot.telegram.webhook_secret', 'tg-secret-123');
});

function makeTestBook(string $slug = 'growth-book'): Book
{
    $cat = Category::query()->create(['name' => 'প্রযুক্তি', 'name_en' => 'Tech', 'slug' => 'tech-'.uniqid(), 'is_active' => true]);
    $u = User::factory()->create();
    $author = Author::query()->create(['user_id' => $u->id, 'pen_name' => 'Zahid', 'slug' => 'z-'.uniqid(), 'status' => 'approved', 'revenue_share_pct' => 80]);

    return Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => 'AI প্রোডাক্টিভিটি',
        'title_en' => 'AI Productivity',
        'slug' => $slug,
        'language' => 'bn',
        'price_bdt' => 9900,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'status' => 'published',
        'published_at' => now(),
    ]);
}

it('publishes books to Facebook Page via BookSocialPublisherService and stores mapping', function (): void {
    Http::fake([
        '*/734990249697122/feed*' => Http::response(['id' => '734990249697122_555'], 200),
    ]);

    $book = makeTestBook('fb-pub-book');
    $res = app(BookSocialPublisherService::class)->publishBookToFacebook($book);

    expect($res['ok'])->toBeTrue()
        ->and($res['post'])->toBeInstanceOf(MetaPublishedPost::class)
        ->and(MetaPublishedPost::query()->where('external_post_id', '734990249697122_555')->where('book_id', $book->id)->exists())->toBeTrue();
});

it('supports Telegram /post, /digest, /comments, and unhide_comment callback', function (): void {
    Http::fake([
        '*/734990249697122/feed*' => Http::response(['id' => '734990249697122_777'], 200),
        '*/c_hid_1*' => Http::response(['success' => true], 200),
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    makeTestBook('tg-post-book');
    $log = MetaCommentLog::query()->create([
        'channel' => 'facebook',
        'post_id' => 'p_1',
        'comment_id' => 'c_hid_1',
        'sender_name' => 'Guest',
        'message' => '01711111111',
        'intent' => 'pii_leak',
        'action_taken' => 'hidden_pii',
        'is_hidden' => true,
        'created_at' => now(),
    ]);

    $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-123'];

    $this->postJson('/api/v1/webhooks/telegram', ['message' => ['chat' => ['id' => 848942559], 'text' => '/post tg-post-book']], $headers)->assertOk();
    $this->postJson('/api/v1/webhooks/telegram', ['message' => ['chat' => ['id' => 848942559], 'text' => '/digest']], $headers)->assertOk();
    $this->postJson('/api/v1/webhooks/telegram', ['message' => ['chat' => ['id' => 848942559], 'text' => '/comments']], $headers)->assertOk();
    $this->postJson('/api/v1/webhooks/telegram', [
        'callback_query' => ['id' => 'cb_u', 'data' => "unhide_comment:{$log->id}", 'message' => ['chat' => ['id' => 848942559]]],
    ], $headers)->assertOk();

    expect($log->fresh()->is_hidden)->toBeFalse();
    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'Published to Facebook'));
    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'LearnVow Daily Digest'));
    Http::assertSent(fn ($req) => str_contains($req->data()['text'] ?? '', 'Recent Comments'));
});

it('sends hashed PII Meta Conversions API events, POST_PURCHASE_UPDATE, and WhatsApp templates', function (): void {
    config()->set('bot.capi.enabled', true);
    config()->set('bot.capi.pixel_id', '1234567890');
    config()->set('bot.capi.access_token', 'fake-capi-token');
    config()->set('bot.whatsapp.enabled', true);
    config()->set('bot.whatsapp.phone_number_id', '99887766');
    config()->set('bot.whatsapp.access_token', 'fake-wa-token');

    Http::fake([
        '*/1234567890/events*' => Http::response(['events_received' => 1], 200),
        '*/me/messages*' => Http::response(['message_id' => 'm_tag'], 200),
        '*/99887766/messages*' => Http::response(['messages' => [['id' => 'wamid.1']]], 200),
    ]);

    $user = User::factory()->create(['email' => 'Reader@Example.com', 'phone' => '+8801712345678']);

    expect(app(MetaConversionsApiService::class)->sendEvent('Purchase', $user, 'evt_1', ['currency' => 'BDT', 'value' => 99]))->toBeTrue();
    expect(app(MetaMessengerClient::class)->sendPostPurchaseUpdate('PSID_BUYER', 'আপনার অর্ডার কনফার্ম হয়েছে!'))->toBeTrue();
    expect(app(MetaWhatsAppClient::class)->sendTemplate('8801712345678', 'order_confirmed', 'bn', ['LV-001']))->toBeTrue();

    Http::assertSent(fn ($req) => str_contains($req->url(), '1234567890/events')
        && ($req->data()['data'][0]['user_data']['em'][0] ?? '') === hash('sha256', 'reader@example.com'));
    Http::assertSent(fn ($req) => str_contains($req->url(), '/me/messages')
        && ($req->data()['tag'] ?? '') === 'POST_PURCHASE_UPDATE');
    Http::assertSent(fn ($req) => str_contains($req->url(), '99887766/messages')
        && ($req->data()['type'] ?? '') === 'template');
});

it('verifies and handles Instagram webhook DM and comment events cleanly', function (): void {
    config()->set('bot.instagram.verify_token', 'ig-verify-1');
    config()->set('bot.instagram.enabled', false); // config-gated safely

    $this->get('/api/v1/webhooks/instagram?hub.mode=subscribe&hub.verify_token=ig-verify-1&hub.challenge=9911')
        ->assertOk()
        ->assertSee('9911');

    $body = json_encode([
        'object' => 'instagram',
        'entry' => [[
            'id' => 'IG_PAGE_1',
            'messaging' => [[
                'sender' => ['id' => 'IG_USER_1'],
                'message' => ['mid' => 'ig_mid_1', 'text' => 'hi ig'],
            ]],
        ]],
    ]);
    $sig = 'sha256='.hash_hmac('sha256', $body, 'test-secret');

    $this->call('POST', '/api/v1/webhooks/instagram', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $body)->assertOk();

    expect(BotConversation::query()->where('channel', BotConversation::CHANNEL_INSTAGRAM)->where('external_user_id', 'IG_USER_1')->exists())->toBeTrue();
});
