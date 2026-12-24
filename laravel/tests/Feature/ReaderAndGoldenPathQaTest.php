<?php

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Category;
use App\Models\Collection as BookCollection;
use App\Models\Device;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ReadingClub;
use App\Models\ReadingProgress;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserBook;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    SubscriptionPlan::query()->firstOrCreate(
        ['slug' => 'premium-monthly'],
        [
            'name' => 'LearnVow Premium',
            'name_bn' => 'লার্নভাউ প্রিমিয়াম',
            'price_poisha' => 9900,
            'trial_days' => 7,
            'billing_cycle_days' => 30,
            'grace_days' => 3,
            'is_active' => true,
        ]
    );
});

function makeQaReader(string $email = 'qa.reader@learnvow.test'): User
{
    $user = User::factory()->create([
        'name' => 'QA Reader',
        'email' => $email,
        'phone' => '+88017'.random_int(10000000, 99999999),
        'status' => 'active',
        'plan' => 'free',
    ]);
    $user->assignRole('reader');

    return $user;
}

function makeQaPublishedBook(array $overrides = []): Book
{
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);

    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'QA Author',
        'pen_name_en' => 'QA Author',
        'slug' => 'qa-author-'.uniqid(),
        'type' => 'author',
        'revenue_share_pct' => 80,
        'status' => 'approved',
    ]);

    $category = Category::query()->firstOrCreate(
        ['slug' => 'fiction'],
        ['name' => 'উপন্যাস', 'name_en' => 'Fiction', 'sort_order' => 1]
    );

    $book = Book::query()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'title' => 'একটি চমৎকার বাংলা বই',
        'title_en' => 'A Wonderful Bangla Book With A Long Title',
        'slug' => 'qa-book-'.uniqid(),
        'description' => 'Sample description',
        'language' => 'bn',
        'price_bdt' => 15000,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'sample_percent' => 10,
        'status' => 'published',
        'published_at' => now(),
    ], $overrides));

    BookChapter::query()->create([
        'book_id' => $book->id,
        'chapter_number' => 1,
        'slug' => 'chapter-1',
        'title' => 'Chapter 1',
        'content_html' => '<p>This is a short nine word sample chapter text.</p>',
        'word_count' => 9,
        'is_sample' => true,
    ]);

    return $book;
}

test('READER-001: API device delete revokes own device, forbids others, and 404s missing', function (): void {
    $reader1 = makeQaReader('r1@learnvow.test');
    $reader2 = makeQaReader('r2@learnvow.test');

    $ownDevice = Device::query()->create([
        'user_id' => $reader1->id,
        'device_id' => 'web-own-1',
        'device_name' => 'Chrome Desktop',
        'platform' => 'web',
        'last_seen_at' => now(),
    ]);

    $otherDevice = Device::query()->create([
        'user_id' => $reader2->id,
        'device_id' => 'web-other-1',
        'device_name' => 'Other Phone',
        'platform' => 'android',
        'last_seen_at' => now(),
    ]);

    $token = $reader1->createToken('test')->plainTextToken;
    $this->withHeader('X-Device-Id', 'qa-test-device');

    $this->withToken($token)
        ->deleteJson('/api/v1/me/devices/'.$otherDevice->id)
        ->assertForbidden();

    $this->withToken($token)
        ->deleteJson('/api/v1/me/devices/99999')
        ->assertNotFound();

    $this->withToken($token)
        ->deleteJson('/api/v1/me/devices/'.$ownDevice->id)
        ->assertOk()
        ->assertJsonPath('device.id', $ownDevice->id);

    expect($ownDevice->fresh()->revoked_at)->not->toBeNull();
    expect($otherDevice->fresh()->revoked_at)->toBeNull();
});

test('READER-002: /collections renders cleanly with 0 collections and with populated shelves', function (): void {
    $reader = makeQaReader('collections@learnvow.test');
    $book = makeQaPublishedBook();

    $this->actingAs($reader)
        ->get('/collections')
        ->assertOk();

    $collection = BookCollection::query()->create([
        'user_id' => $reader->id,
        'name' => 'My Favorites',
        'slug' => 'my-favorites',
    ]);
    $collection->books()->attach($book->id, ['sort_order' => 1]);

    $this->actingAs($reader)
        ->get('/collections')
        ->assertOk()
        ->assertSee('My Favorites')
        ->assertSee($book->title);
});

test('READER-003: Reader can create and reply to support tickets via web and API', function (): void {
    $reader = makeQaReader('support.reader@learnvow.test');

    $this->actingAs($reader)
        ->get('/support')
        ->assertOk()
        ->assertSee('Support Tickets');

    $this->actingAs($reader)
        ->post('/support', [
            'subject' => 'Payment TrxID Help',
            'message' => 'I sent bKash payment 10 minutes ago.',
        ])
        ->assertRedirect('/support');

    $ticket = SupportTicket::query()->where('user_id', $reader->id)->first();
    expect($ticket)->not->toBeNull()
        ->and($ticket->subject)->toBe('Payment TrxID Help')
        ->and($ticket->messages()->count())->toBe(1);

    $this->actingAs($reader)
        ->post('/support/'.$ticket->id.'/reply', [
            'body' => 'Here is my sender number.',
        ])
        ->assertRedirect('/support');

    expect($ticket->messages()->count())->toBe(2);

    $token = $reader->createToken('support-api')->plainTextToken;
    $this->withHeader('X-Device-Id', 'qa-test-device');
    $this->withToken($token)
        ->postJson('/api/v1/support/tickets', [
            'subject' => 'API Ticket',
            'message' => 'Reader issue from app.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.subject', 'API Ticket');

    // FAQ page links to /support
    $this->actingAs($reader)
        ->get('/help')
        ->assertOk()
        ->assertSee('/support');
});

test('READER-004 & GP-004: /library, /my-library, /orders, and API /me/library & /orders work and isolate users', function (): void {
    $reader = makeQaReader('lib.reader@learnvow.test');
    $other = makeQaReader('other.reader@learnvow.test');
    $book = makeQaPublishedBook(['title' => 'Owned Book Title', 'title_en' => 'Owned Book Title']);

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'purchase',
        'granted_at' => now(),
    ]);

    $this->get('/library')->assertRedirect('/login');
    $this->get('/my-library')->assertRedirect('/login');
    $this->get('/orders')->assertRedirect('/login');

    $this->actingAs($reader)->get('/library')->assertOk()->assertSee('Owned Book Title');
    $this->actingAs($reader)->get('/my-library')->assertOk()->assertSee('Owned Book Title');
    $this->actingAs($reader)->get('/en/my-library')->assertOk()->assertSee('Owned Book Title');
    $this->actingAs($reader)->get('/orders')->assertOk();

    $token = $reader->createToken('lib')->plainTextToken;
    $this->withHeader('X-Device-Id', 'qa-test-device');
    $this->withToken($token)
        ->getJson('/api/v1/me/library')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.slug', $book->slug);

    auth('web')->logout();
    app('auth')->forgetGuards();

    $otherToken = $other->createToken('other')->plainTextToken;
    $this->withToken($otherToken)
        ->getJson('/api/v1/me/library')
        ->assertOk()
        ->assertJsonPath('meta.total', 0);
});

test('READER-005: Profile edit & delete prevent role/plan escalation and log audit trail', function (): void {
    $reader = makeQaReader('profile.reader@learnvow.test');

    $this->actingAs($reader)
        ->get('/account/profile')
        ->assertOk()
        ->assertSee($reader->name);

    $this->actingAs($reader)
        ->from('/account/profile')
        ->put('/account/profile', [
            'name' => 'Updated Reader Name',
            'locale' => 'bn',
            'country' => 'BD',
            'role' => 'super-admin',
            'plan' => 'premium',
            'status' => 'active',
        ])
        ->assertRedirect('/account/profile');

    $reader->refresh();
    expect($reader->name)->toBe('Updated Reader Name')
        ->and($reader->locale)->toBe('bn')
        ->and($reader->plan)->toBe('free')
        ->and($reader->hasRole('super-admin'))->toBeFalse();

    $token = $reader->createToken('profile-api')->plainTextToken;
    $this->withHeader('X-Device-Id', 'qa-test-device');
    $this->withToken($token)
        ->patchJson('/api/v1/me', [
            'name' => 'API Updated Name',
            'locale' => 'en',
            'roles' => ['admin'],
            'plan' => 'premium',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'API Updated Name')
        ->assertJsonPath('data.plan', 'free');

    $this->actingAs($reader)
        ->delete('/account/profile', ['confirm_delete' => 'DELETE'])
        ->assertRedirect('/');

    expect($reader->fresh()->status)->toBe('banned');
    expect(AuditLog::query()->where('action', 'account.self_deleted')->where('actor_id', $reader->id)->exists())->toBeTrue();
});

test('READER-006 & GP-001: Order detail displays line items and allows fixing a submitted TrxID', function (): void {
    $reader = makeQaReader('fixtrx@learnvow.test');
    $book = makeQaPublishedBook(['price_bdt' => 15000]);

    $order = app(\App\Services\BillingService::class)->createBookOrder($reader, $book, 'manual');

    $oldPayment = app(\App\Services\BillingService::class)->submitManualPayment(
        order: $order,
        user: $reader,
        provider: 'bkash',
        trxId: 'OLDTRX1111',
        amountPoisha: 15000,
        senderNumber: '01711111111',
    );

    // GP-001: line items visible on order page
    $this->actingAs($reader)
        ->get('/orders/'.$order->id)
        ->assertOk()
        ->assertSee($book->title)
        ->assertSee('Fix TrxID / Resubmit Payment');

    // READER-006: replace mismatched TrxID
    $this->actingAs($reader)
        ->post('/orders/'.$order->id.'/fix-trx', [
            'provider' => 'bkash',
            'trx_id' => 'NEWTRX9999',
            'amount_bdt' => '150.00',
            'sender_number' => '01711111111',
        ])
        ->assertRedirect('/orders/'.$order->id);

    expect($oldPayment->fresh()->status)->toBe('rejected');
    expect(Payment::query()->where('trx_id', 'NEWTRX9999')->where('status', 'submitted')->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'payment.trx_corrected')->exists())->toBeTrue();
});

test('READER-008: Homepage displays Continue Reading rail for signed-in reader with progress', function (): void {
    $reader = makeQaReader('continue@learnvow.test');
    $book = makeQaPublishedBook(['title' => 'Continue Reading Book', 'title_en' => 'Continue Reading Book']);

    ReadingProgress::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'chapter' => 'Chapter 1',
        'percent' => 35,
        'page' => 7,
        'total_pages' => 20,
        'reading_seconds' => 180,
        'last_read_at' => now(),
    ]);

    $this->actingAs($reader)
        ->get('/en')
        ->assertOk()
        ->assertSee('Continue Reading')
        ->assertSee('Continue Reading Book');
});

test('READER-010 & READER-018: Owned book checkout redirects to library; duplicate pending order is reused', function (): void {
    $reader = makeQaReader('checkout.guard@learnvow.test');
    $book = makeQaPublishedBook(['price_bdt' => 12000]);

    $token = $reader->createToken('orders')->plainTextToken;
    $this->withHeader('X-Device-Id', 'qa-test-device');
    $first = $this->withToken($token)
        ->postJson('/api/v1/orders', ['type' => 'book', 'book_slug' => $book->slug])
        ->assertCreated()
        ->json('data.id');

    $second = $this->withToken($token)
        ->postJson('/api/v1/orders', ['type' => 'book', 'book_slug' => $book->slug])
        ->assertCreated()
        ->json('data.id');

    expect($second)->toBe($first);

    // Once entitled, /checkout/books/{slug} redirects to library
    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'purchase',
        'granted_at' => now(),
    ]);

    $this->actingAs($reader)
        ->get('/checkout/books/'.$book->slug)
        ->assertRedirect('/library');
});

test('READER-013 & READER-025: Club API does not leak PII and vocabulary accepts meaning alias', function (): void {
    $reader = makeQaReader('pii.reader@learnvow.test');
    $token = $reader->createToken('eng')->plainTextToken;
    $this->withHeader('X-Device-Id', 'qa-test-device');

    $clubRes = $this->withToken($token)
        ->postJson('/api/v1/clubs', [
            'name' => 'QA Reading Club',
            'description' => 'Safe club',
        ])
        ->assertCreated();

    $clubJson = $clubRes->json('data');
    expect($clubJson['owner'])->toBe(['id' => $reader->id, 'name' => $reader->name])
        ->and(array_key_exists('email', $clubJson['owner']))->toBeFalse()
        ->and(array_key_exists('phone', $clubJson['owner']))->toBeFalse();

    $slug = $clubJson['slug'];
    $postRes = $this->withToken($token)
        ->postJson('/api/v1/clubs/'.$slug.'/posts', [
            'body' => 'Hello club!',
        ])
        ->assertCreated();

    $postUser = $postRes->json('data.user');
    expect($postUser)->toBe(['id' => $reader->id, 'name' => $reader->name])
        ->and(array_key_exists('email', $postUser))->toBeFalse();

    // READER-025: vocabulary meaning alias
    $this->withToken($token)
        ->postJson('/api/v1/vocabulary', [
            'word' => 'অঙ্গীকার',
            'meaning' => 'প্রতিশ্রুতি',
        ])
        ->assertCreated()
        ->assertJsonPath('data.meaning_bn', 'প্রতিশ্রুতি');
});

test('READER-014, READER-022 & GP-003: Reader page includes loading skeleton and realistic totalPages', function (): void {
    $reader = makeQaReader('reader.ui@learnvow.test');
    $book = makeQaPublishedBook(['page_count' => null, 'is_free' => true, 'price_bdt' => 0]);

    $response = $this->actingAs($reader)
        ->get('/reader/'.$book->slug)
        ->assertOk()
        ->assertSee('reader-loading-skeleton');

    // 9-word chapter with null page_count must compute totalPages = 1, NOT 25
    expect($response->getContent())->toContain('"totalPages":1')
        ->not->toContain('"totalPages":25');
});

test('READER-015, READER-016, READER-017, READER-019, READER-020, READER-023: UI regressions fixed', function (): void {
    $reader = makeQaReader('ui.checks@learnvow.test');
    $book = makeQaPublishedBook();

    // READER-015 & READER-019: Wallet displays ৳0.00 (not "Free") and API returns pending_topups
    $this->actingAs($reader)
        ->get('/wallet')
        ->assertOk()
        ->assertSee('৳0.00');

    $token = $reader->createToken('wallet')->plainTextToken;
    $this->withHeader('X-Device-Id', 'qa-test-device');
    $this->withToken($token)
        ->getJson('/api/v1/wallet')
        ->assertOk()
        ->assertJsonStructure(['balance_poisha', 'pending_topups', 'transactions']);

    // READER-016: Subscription button does not duplicate (৳99)
    $subHtml = $this->actingAs($reader)
        ->get('/subscription')
        ->assertOk()
        ->getContent();
    expect($subHtml)->not->toContain('(৳99) (৳99)');

    // READER-017: Language toggle on /books/{slug} redirects to /bn/books/{slug}
    $this->actingAs($reader)
        ->post('/locale', [
            'locale' => 'bn',
            'redirect' => '/books/'.$book->slug,
        ])
        ->assertRedirect('/bn/books/'.$book->slug);

    // READER-020: Current device badge renders when cookie matches
    Device::query()->create([
        'user_id' => $reader->id,
        'device_id' => 'web-current-cookie-id',
        'device_name' => 'Current Browser',
        'platform' => 'web',
        'last_seen_at' => now(),
    ]);

    $this->actingAs($reader)
        ->withCookie('learnvow_device_id', 'web-current-cookie-id')
        ->get('/account/devices')
        ->assertOk()
        ->assertSee('This device');

    // READER-023: Book card title link has full title tooltip attribute
    $this->actingAs($reader)
        ->get('/en/books')
        ->assertOk()
        ->assertSee('title="'.$book->title_en.'"', false);
});
