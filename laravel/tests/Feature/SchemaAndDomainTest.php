<?php

use App\Models\Author;
use App\Models\AuthorPayout;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Highlight;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PdfDownload;
use App\Models\PrintEdition;
use App\Models\ReadingProgress;
use App\Models\Report;
use App\Models\Review;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use App\Models\WalletTransaction;
use App\Services\EntitlementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('creates a user_books entitlement when a bought book order is marked paid', function () {
    $reader = User::factory()->create(['plan' => 'pay_per_book']);
    $book = Book::factory()->create([
        'price_bdt' => 15000,
        'is_free' => false,
    ]);

    $entitlements = app(EntitlementService::class);
    expect($entitlements->userCanAccessBook($reader, $book))->toBeFalse();

    $order = Order::factory()->create([
        'user_id' => $reader->id,
        'type' => 'book',
        'subtotal_poisha' => 15000,
        'fee_poisha' => 300,
        'total_poisha' => 15000,
        'status' => 'pending',
    ]);

    $split = OrderItem::splitPoisha(15000, 300, 80);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'item_type' => 'ebook',
        'title_snapshot' => $book->title,
        'unit_price_poisha' => 15000,
        'gross_poisha' => 15000,
        'fee_poisha' => 300,
        'net_poisha' => $split['net_poisha'],
        'author_share_pct' => 80,
        'author_share' => $split['author_share'],
        'platform_share' => $split['platform_share'],
    ]);

    // Pending order MUST NOT grant entitlement
    expect(UserBook::query()->where('user_id', $reader->id)->where('book_id', $book->id)->exists())->toBeFalse();

    // Admin verifies manual payment -> order transitions to paid
    $order->update([
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $userBook = UserBook::query()
        ->where('user_id', $reader->id)
        ->where('book_id', $book->id)
        ->first();

    expect($userBook)->not->toBeNull();
    expect($userBook->source)->toBe('owned');
    expect($userBook->order_id)->toBe($order->id);
    expect($userBook->expires_at)->toBeNull();
    expect($entitlements->userCanAccessBook($reader, $book))->toBeTrue();
});

it('creates a gift user_books entitlement for the recipient when a gift order is paid', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $book = Book::factory()->create(['price_bdt' => 12000, 'is_free' => false]);

    $order = Order::factory()->paid()->create([
        'user_id' => $sender->id,
        'type' => 'gift',
        'recipient_user_id' => $recipient->id,
        'subtotal_poisha' => 12000,
        'total_poisha' => 12000,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'item_type' => 'ebook',
    ]);

    $userBook = UserBook::query()
        ->where('user_id', $recipient->id)
        ->where('book_id', $book->id)
        ->first();

    expect($userBook)->not->toBeNull();
    expect($userBook->source)->toBe('gift');
    expect($userBook->granted_by_user_id)->toBe($sender->id);
});

it('rejects duplicate trx_id at the database level', function () {
    $order1 = Order::factory()->create();
    $order2 = Order::factory()->create();

    Payment::factory()->create([
        'order_id' => $order1->id,
        'user_id' => $order1->user_id,
        'method' => 'manual',
        'provider' => 'bkash',
        'trx_id' => 'DUPTRX99887766',
        'status' => 'pending',
    ]);

    expect(fn () => Payment::factory()->create([
        'order_id' => $order2->id,
        'user_id' => $order2->user_id,
        'method' => 'manual',
        'provider' => 'bkash',
        'trx_id' => 'DUPTRX99887766',
        'status' => 'pending',
    ]))->toThrow(QueryException::class);
});

it('encrypts author payout and KYC fields at rest and hides them from serialization', function () {
    $author = Author::factory()->create([
        'nid_number' => '19950123456789012',
        'bkash_number' => '01799887766',
        'bank_account_number' => '1234567890123',
    ]);

    $rawRow = DB::table('authors')->where('id', $author->id)->first();

    expect($rawRow->nid_number)->not->toBe('19950123456789012');
    expect($rawRow->bkash_number)->not->toBe('01799887766');
    expect($rawRow->bank_account_number)->not->toBe('1234567890123');

    $fresh = $author->fresh();
    expect($fresh->nid_number)->toBe('19950123456789012');
    expect($fresh->bkash_number)->toBe('01799887766');
    expect($fresh->bank_account_number)->toBe('1234567890123');

    $serialized = $fresh->toArray();
    expect($serialized)->not->toHaveKeys([
        'nid_number',
        'bkash_number',
        'bank_account_name',
        'bank_account_number',
        'bank_name',
        'bank_branch',
        'bank_routing_number',
    ]);

    $payout = AuthorPayout::factory()->create([
        'author_id' => $author->id,
        'destination_snapshot' => '01799887766',
    ]);
    $rawPayout = DB::table('author_payouts')->where('id', $payout->id)->first();
    expect($rawPayout->destination_snapshot)->not->toBe('01799887766');
    expect($payout->fresh()->destination_snapshot)->toBe('01799887766');
    expect($payout->toArray())->not->toHaveKey('destination_snapshot');
});

it('never exposes raw private storage paths in serialized models', function () {
    $bookFile = BookFile::factory()->create([
        'storage_path' => 'books/private/secret-master.epub',
        'original_filename' => 'secret-master.epub',
    ]);
    $printEdition = PrintEdition::factory()->create([
        'print_file_path' => 'print-masters/secret-print.pdf',
    ]);
    $pdfDownload = PdfDownload::factory()->create([
        'watermarked_path' => 'watermarked-pdfs/secret-buyer.pdf',
    ]);

    expect($bookFile->toArray())->not->toHaveKeys(['storage_path', 'original_filename']);
    expect($bookFile->toJson())->not->toContain('secret-master.epub');
    expect($printEdition->toArray())->not->toHaveKey('print_file_path');
    expect($pdfDownload->toArray())->not->toHaveKey('watermarked_path');
});

it('calculates integer poisha author/platform splits and maintains wallet ledger balance', function () {
    // ৳150 book (15000 poisha) - ৳3 fee (300 poisha) = ৳147 net (14700 poisha) -> 80% = ৳117.60 (11760 poisha)
    $split = OrderItem::splitPoisha(15000, 300, 80);

    expect($split)->toBe([
        'net_poisha' => 14700,
        'author_share' => 11760,
        'platform_share' => 2940,
    ]);
    expect($split['author_share'] + $split['platform_share'])->toBe($split['net_poisha']);

    $user = User::factory()->create();
    $tx1 = WalletTransaction::record($user, 'credit_topup', 50000, 'TOPUP-1', 'Initial credit');
    $tx2 = WalletTransaction::record($user, 'debit_purchase', -15000, 'ORD-1', 'Book order');

    expect($tx1->balance_after_poisha)->toBe(50000);
    expect($tx2->balance_after_poisha)->toBe(35000);
    expect($user->walletBalancePoisha())->toBe(35000);
});

it('enforces unique reading progress per user and book with idempotent upsert and 48h report SLA', function () {
    $user = User::factory()->create();
    $book = Book::factory()->create();

    $first = ReadingProgress::upsertForUserBook($user->id, $book->id, [
        'cfi' => 'epubcfi(/6/4!/4/2/2:0)',
        'percent' => 5.00,
        'page' => 10,
        'reading_seconds' => 200,
    ]);
    expect($first->qualifiesForSubscriptionPool())->toBeFalse();

    $second = ReadingProgress::upsertForUserBook($user->id, $book->id, [
        'cfi' => 'epubcfi(/6/8!/4/2/12:0)',
        'percent' => 14.50,
        'page' => 29,
        'reading_seconds' => 650,
    ]);

    expect($second->id)->toBe($first->id);
    expect(ReadingProgress::query()->where('user_id', $user->id)->where('book_id', $book->id)->count())->toBe(1);
    expect($second->qualifiesForSubscriptionPool())->toBeTrue();

    expect(fn () => DB::table('reading_progress')->insert([
        'user_id' => $user->id,
        'book_id' => $book->id,
        'percent' => 20,
        'reading_seconds' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    $report = Report::factory()->create(['sla_due_at' => null]);
    expect($report->sla_due_at)->not->toBeNull();
    expect(now()->diffInHours($report->sla_due_at, false))->toBeGreaterThanOrEqual(47);
});

it('seeds complete LearnVow sample dataset idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::role('super-admin')->count())->toBe(1);
    expect(User::role('admin')->count())->toBe(1);
    expect(Author::query()->where('status', 'approved')->count())->toBe(2);
    expect(Book::query()->count())->toBe(12);
    expect(Book::query()->where('is_public_domain', true)->count())->toBe(4);
    expect(Book::query()->where('is_free', true)->count())->toBe(6);
    expect(Book::query()->where('is_free', false)->count())->toBe(6);

    $readers = User::query()->whereIn('email', [
        'reader.free@learnvow.test',
        'reader.buyer@learnvow.test',
        'reader.premium@learnvow.test',
    ])->get()->keyBy('plan');

    expect($readers)->toHaveCount(3);
    expect($readers->keys()->sort()->values()->all())->toBe(['free', 'pay_per_book', 'premium']);

    $plan = SubscriptionPlan::query()->where('slug', 'learnvow-premium-monthly')->first();
    expect($plan)->not->toBeNull();
    expect($plan->price_poisha)->toBe(9900);
    expect($plan->trial_days)->toBe(7);

    expect(ReadingProgress::query()->count())->toBeGreaterThanOrEqual(3);
    expect(Highlight::query()->count())->toBeGreaterThanOrEqual(2);
    expect(Review::query()->count())->toBeGreaterThanOrEqual(2);
    expect(UserBook::query()->where('source', 'owned')->count())->toBe(2);
});
