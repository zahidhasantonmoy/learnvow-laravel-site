<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BotConversation;
use App\Models\Category;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Bot\BotToolRegistry;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    config()->set('bot.telegram.enabled', true);
    config()->set('bot.telegram.bot_token', 'fake-tg-token');
    config()->set('bot.telegram.owner_chat_id', '848942559');
});

it('queues outbound book cover confirmation image and quick replies via send_book_cover_preview', function (): void {
    $cat = Category::query()->create(['name' => 'Fiction', 'name_en' => 'Fiction', 'slug' => 'fiction', 'is_active' => true]);
    $author = Author::query()->create([
        'user_id' => User::factory()->create()->id,
        'pen_name' => 'Charles Dickens',
        'slug' => 'charles-dickens',
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);
    Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => 'A Christmas Carol',
        'title_en' => 'A Christmas Carol',
        'slug' => 'a-christmas-carol',
        'language' => 'en',
        'price_bdt' => 0,
        'is_free' => true,
        'is_public_domain' => true,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_COM_1',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);

    $visualActions = ['images' => [], 'book_cards' => [], 'quick_replies' => []];
    $res = app(BotToolRegistry::class)->execute('send_book_cover_preview', ['book_slug' => 'a-christmas-carol'], $conv, $visualActions);

    expect($res['ok'])->toBeTrue()
        ->and($res['title'])->toBe('A Christmas Carol')
        ->and(count($visualActions['quick_replies']))->toBeGreaterThanOrEqual(3);
});

it('logs unavailable book requests to Filament SupportTicket and alerts owner on Telegram', function (): void {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_REQ_1',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);

    $visualActions = ['images' => [], 'book_cards' => [], 'quick_replies' => []];
    $res = app(BotToolRegistry::class)->execute('log_book_request', [
        'book_title' => 'প্যারাডক্সিক্যাল সাজিদ',
        'author_name' => 'আরিফ আজাদ',
    ], $conv, $visualActions);

    expect($res['ok'])->toBeTrue()
        ->and(SupportTicket::query()->where('subject', 'like', '%[Book Request]%')->count())->toBe(1);

    Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org') && str_contains($req->data()['text'], 'NEW BOOK REQUEST'));
});
