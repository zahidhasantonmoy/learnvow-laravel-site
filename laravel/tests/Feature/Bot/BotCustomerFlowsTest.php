<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BotConversation;
use App\Models\BotUserLink;
use App\Models\Category;
use App\Models\MfsSmsLog;
use App\Models\OtpCode;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Bot\BotToolRegistry;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    config()->set('bot.meta.page_access_token', 'fake-page-token');
    config()->set('bot.support.phone', '+880 1700-999999');
});

it('blocks unlinked guests from reading order or account details', function (): void {
    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_GUEST_1',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);

    $tools = app(BotToolRegistry::class);

    $orders = $tools->execute('diagnose_my_orders', [], $conv);
    $summary = $tools->execute('get_my_account_summary', [], $conv);

    expect($orders['ok'])->toBeFalse()
        ->and($orders['error'])->toContain('AUTH_REQUIRED')
        ->and($summary['ok'])->toBeFalse()
        ->and($summary['error'])->toContain('AUTH_REQUIRED');
});

it('allows searching live books and returning pricing without login', function (): void {
    $cat = Category::query()->create([
        'name' => 'প্রযুক্তি',
        'name_en' => 'Technology',
        'slug' => 'technology',
        'is_active' => true,
    ]);
    $authorUser = User::factory()->create();
    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Zahid Author',
        'slug' => 'zahid-author',
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);
    Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => 'AI Agents Handbook',
        'title_en' => 'AI Agents Handbook',
        'slug' => 'ai-agents-handbook',
        'language' => 'en',
        'price_bdt' => 15000,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_PUB_1',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);

    $tools = app(BotToolRegistry::class);
    $res = $tools->execute('search_books', ['query' => 'AI Agents'], $conv);

    expect($res['ok'])->toBeTrue()
        ->and($res['count'])->toBe(1)
        ->and($res['books'][0]['price_bdt'])->toBe('৳150');

    $pricing = $tools->execute('get_pricing_and_payment_info', [], $conv);
    expect($pricing['ok'])->toBeTrue()
        ->and($pricing['premium_plan']['price_bdt'])->toContain('৳99');
});

it('registers a brand-new LearnVow Reader account via Phone OTP inside chat', function (): void {
    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_NEW_USER',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);

    OtpCode::query()->create([
        'phone' => '+8801712345678',
        'code_hash' => Hash::make('482910'),
        'purpose' => 'auth',
        'attempts' => 0,
        'expires_at' => now()->addMinutes(30),
    ]);

    $tools = app(BotToolRegistry::class);
    $res = $tools->execute('register_new_account_with_otp', [
        'name' => 'Karim Uddin',
        'phone' => '01712345678',
        'otp_code' => '482910',
    ], $conv);

    expect($res['ok'])->toBeTrue()
        ->and($res['user_name'])->toBe('Karim Uddin');

    $user = User::query()->where('phone', '+8801712345678')->first();
    expect($user)->not->toBeNull()
        ->and($user->hasRole('reader'))->toBeTrue()
        ->and($user->phone_verified_at)->not->toBeNull()
        ->and(BotUserLink::query()->where('external_user_id', 'PSID_NEW_USER')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('creates book order in chat, auto-verifies matching SMS TrxID, and diagnoses mismatch safely', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('super-admin');

    $buyer = User::factory()->create(['status' => 'active', 'phone_verified_at' => now()]);
    $buyer->assignRole('reader');

    $cat = Category::query()->create(['name' => 'Fiction', 'name_en' => 'Fiction', 'slug' => 'fiction', 'is_active' => true]);
    $authorUser = User::factory()->create();
    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Test Author',
        'slug' => 'test-author',
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);
    $book = Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => 'Paid Book',
        'title_en' => 'Paid Book',
        'slug' => 'paid-book',
        'language' => 'bn',
        'price_bdt' => 10000,
        'is_free' => false,
        'is_public_domain' => false,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_BUYER_1',
        'user_id' => $buyer->id,
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);
    BotUserLink::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_BUYER_1',
        'user_id' => $buyer->id,
        'verified_via' => 'phone_otp',
        'verified_at' => now(),
    ]);

    $tools = app(BotToolRegistry::class);

    // 1. Create order in chat
    $orderRes = $tools->execute('create_order_in_chat', [
        'order_type' => 'book',
        'book_slug' => 'paid-book',
    ], $conv);
    expect($orderRes['ok'])->toBeTrue()
        ->and($orderRes['total_bdt'])->toBe('৳100');

    // 2. Simulate official bKash SMS already received by SMS Gateway
    MfsSmsLog::query()->create([
        'provider' => 'bkash',
        'sender_address' => 'bKash',
        'raw_body' => 'You have received Tk 100.00 TrxID BKA123456',
        'trx_id' => 'BKA123456',
        'amount_poisha' => 10000,
        'sender_number' => '01700000001',
        'status' => 'unmatched',
        'received_at' => now(),
    ]);

    // 3. Submit TrxID inside chat -> auto-verified instantly!
    $payRes = $tools->execute('submit_or_fix_payment_trx', [
        'order_number' => $orderRes['order_number'],
        'provider' => 'bkash',
        'trx_id' => 'BKA123456',
    ], $conv);

    expect($payRes['ok'])->toBeTrue()
        ->and($payRes['auto_verified'])->toBeTrue()
        ->and($payRes['order_status'])->toBe('paid');

    // 4. Diagnose shows ACTIVE_AND_PAID
    $diag = $tools->execute('diagnose_my_orders', ['order_number' => $orderRes['order_number']], $conv);
    expect($diag['ok'])->toBeTrue()
        ->and($diag['orders'][0]['diagnosis'])->toBe('ACTIVE_AND_PAID');
});

it('hands off thread to human inbox, pauses bot, and creates escalated SupportTicket', function (): void {
    Http::fake([
        '*/me/pass_thread_control*' => Http::response(['success' => true], 200),
    ]);

    $conv = BotConversation::query()->create([
        'channel' => BotConversation::CHANNEL_MESSENGER,
        'external_user_id' => 'PSID_HANDOFF_1',
        'mode' => BotConversation::MODE_BOT_ACTIVE,
        'last_user_message_at' => now(),
    ]);

    $visuals = [];
    $tools = app(BotToolRegistry::class);
    $res = $tools->execute('handoff_to_human', [
        'reason' => 'Payment dispute',
        'summary' => 'Customer wants to talk to a real human agent.',
    ], $conv, $visuals);

    $conv->refresh();
    expect($res['ok'])->toBeTrue()
        ->and($res['handed_off'])->toBeTrue()
        ->and($conv->mode)->toBe(BotConversation::MODE_HUMAN_HANDOFF)
        ->and(SupportTicket::query()->where('status', 'escalated')->count())->toBe(1)
        ->and($visuals['pass_thread_control'] ?? null)->toBe('Payment dispute')
        ->and($visuals['handoff_triggered'] ?? false)->toBeTrue()
        ->and($visuals['action_buttons'][0]['payload'] ?? null)->toBe('RESUME_BOT');

    // pass_thread_control is intentionally deferred until BotOrchestratorService delivers the reply.
    Http::assertNotSent(fn ($req) => str_contains($req->url(), 'pass_thread_control'));
});
