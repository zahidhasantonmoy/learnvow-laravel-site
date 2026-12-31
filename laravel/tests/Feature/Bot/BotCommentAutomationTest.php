<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BotConversation;
use App\Models\Category;
use App\Models\MetaAdMapping;
use App\Models\MetaCommentLog;
use App\Models\MetaPublishedPost;
use App\Models\User;
use App\Services\Bot\BotCommentModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    config()->set('bot.meta.page_id', '734990249697122');
    config()->set('bot.meta.page_access_token', 'fake-page-token');
    config()->set('bot.meta.app_secret', 'test-secret');
    config()->set('bot.comments.enabled', true);
    config()->set('bot.comments.auto_hide_pii', true);
    config()->set('bot.comments.auto_hide_spam', true);
    config()->set('bot.telegram.enabled', true);
    config()->set('bot.telegram.bot_token', 'fake-tg-token');
    config()->set('bot.telegram.owner_chat_id', '848942559');
});

function createPublishedBook(string $title = 'শেখার আনন্দ', string $slug = 'shekhar-anondo'): Book
{
    $cat = Category::query()->create(['name' => 'সাহিত্য', 'name_en' => 'Literature', 'slug' => 'lit-'.uniqid(), 'is_active' => true]);
    $u = User::factory()->create();
    $author = Author::query()->create(['user_id' => $u->id, 'pen_name' => 'Zahid Author', 'slug' => 'auth-'.uniqid(), 'status' => 'approved', 'revenue_share_pct' => 80]);

    return Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => $title,
        'title_en' => 'Joy of Learning',
        'slug' => $slug,
        'language' => 'bn',
        'price_bdt' => 15000,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'status' => 'published',
        'published_at' => now(),
    ]);
}

it('matches mapped post book on pp comment, replies publicly, and sends Private DM once per user', function (): void {
    Http::fake([
        '*/comments*' => Http::response(['id' => 'r_1'], 200),
        '*/messages*' => Http::response(['recipient_id' => 'u_1', 'message_id' => 'm_1'], 200),
    ]);

    $book = createPublishedBook();
    MetaPublishedPost::query()->create([
        'book_id' => $book->id,
        'channel' => MetaPublishedPost::CHANNEL_FACEBOOK,
        'external_post_id' => 'post_100',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $svc = app(BotCommentModerationService::class);
    $log = $svc->process([
        'channel' => 'facebook',
        'post_id' => 'post_100',
        'comment_id' => 'c_pp_1',
        'sender_id' => 'user_99',
        'sender_name' => 'Rafiq',
        'message' => 'pp',
    ]);

    expect($log)->not->toBeNull()
        ->and($log->matched_book_id)->toBe($book->id)
        ->and($log->intent)->toBe('buyer_price')
        ->and($log->action_taken)->toBe('replied_and_dmed')
        ->and($log->private_dm_sent)->toBeTrue();

    // Duplicate comment_id ignored
    expect($svc->process([
        'channel' => 'facebook',
        'post_id' => 'post_100',
        'comment_id' => 'c_pp_1',
        'sender_id' => 'user_99',
        'message' => 'pp',
    ]))->toBeNull();

    // Self-comment from our own Page ID ignored
    expect($svc->process([
        'channel' => 'facebook',
        'post_id' => 'post_100',
        'comment_id' => 'c_self',
        'sender_id' => '734990249697122',
        'message' => 'pp',
    ]))->toBeNull();

    Http::assertSent(fn ($req) => str_contains($req->url(), 'c_pp_1/comments'));
    Http::assertSent(fn ($req) => str_contains($req->url(), '734990249697122/messages')
        && str_contains($req->data()['message']['text'] ?? '', 'শেখার আনন্দ')
        && str_contains($req->data()['message']['text'] ?? '', '৳150'));
});

it('auto-hides public comments containing BD phone number/TrxID and sends safe DM + Telegram alert', function (): void {
    Http::fake([
        '*/c_pii_1*' => Http::response(['success' => true], 200),
        '*/messages*' => Http::response(['message_id' => 'm_pii'], 200),
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $log = app(BotCommentModerationService::class)->process([
        'channel' => 'facebook',
        'post_id' => 'post_101',
        'comment_id' => 'c_pii_1',
        'sender_id' => 'user_pii',
        'sender_name' => 'Karim',
        'message' => 'আমার নাম্বার 01712345678 TrxID: BKA99887766',
    ]);

    expect($log)->not->toBeNull()
        ->and($log->intent)->toBe('pii_leak')
        ->and($log->is_hidden)->toBeTrue()
        ->and($log->private_dm_sent)->toBeTrue();

    Http::assertSent(fn ($req) => str_contains($req->url(), 'c_pii_1') && ($req->data()['is_hidden'] ?? false) === true);
    Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org') && str_contains($req->data()['text'] ?? '', 'PII'));
});

it('auto-hides spam phishing links and alerts Telegram', function (): void {
    Http::fake([
        '*/c_spam_1*' => Http::response(['success' => true], 200),
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $log = app(BotCommentModerationService::class)->process([
        'channel' => 'facebook',
        'post_id' => 'post_102',
        'comment_id' => 'c_spam_1',
        'sender_id' => 'spammer_1',
        'message' => 'Earn money online visit http://scam.example.com',
    ]);

    expect($log->intent)->toBe('spam')->and($log->is_hidden)->toBeTrue();
    Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org') && str_contains($req->data()['text'] ?? '', 'spam'));
});

it('handles Facebook feed comment, ratings review, and Click-to-Messenger Ad referral webhooks', function (): void {
    Http::fake([
        '*/comments*' => Http::response(['id' => 'r_w'], 200),
        '*/messages*' => Http::response(['message_id' => 'm_w'], 200),
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $book = createPublishedBook('টার্গেট বই', 'target-book');
    MetaAdMapping::query()->create([
        'ad_id' => 'AD_98765',
        'ad_name' => 'Launch Ad',
        'book_id' => $book->id,
        'is_active' => true,
    ]);

    $body = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => '734990249697122',
            'changes' => [
                [
                    'field' => 'feed',
                    'value' => [
                        'item' => 'comment',
                        'verb' => 'add',
                        'post_id' => 'p_wh',
                        'comment_id' => 'c_wh_1',
                        'from' => ['id' => 'u_wh', 'name' => 'Nusrat'],
                        'message' => '#ORDER টার্গেট বই',
                    ],
                ],
                [
                    'field' => 'ratings',
                    'value' => [
                        'verb' => 'add',
                        'reviewer_name' => 'Sami',
                        'rating' => 5,
                        'review_text' => 'অসাধারণ প্ল্যাটফর্ম!',
                    ],
                ],
            ],
            'messaging' => [[
                'sender' => ['id' => 'PSID_AD_1'],
                'referral' => ['ad_id' => 'AD_98765', 'source' => 'ADS', 'type' => 'OPEN_THREAD'],
            ]],
        ]],
    ]);
    $sig = 'sha256='.hash_hmac('sha256', $body, 'test-secret');

    $this->call('POST', '/api/v1/webhooks/messenger', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $sig,
    ], $body)->assertOk();

    expect(MetaCommentLog::query()->where('comment_id', 'c_wh_1')->where('intent', 'live_order')->exists())->toBeTrue();
    $conv = BotConversation::query()->where('external_user_id', 'PSID_AD_1')->first();
    expect($conv)->not->toBeNull()
        ->and($conv->meta['ad_context']['book_slug'] ?? null)->toBe('target-book');
    Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org') && str_contains($req->data()['text'] ?? '', 'PAGE REVIEW'));
});
