<?php

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\User;
use App\Support\BnNumeral;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function createQaAuthor(array $authorOverrides = []): array
{
    $user = User::factory()->create(['status' => 'active']);
    $user->syncRoles(['reader', 'author']);

    $author = Author::factory()->create(array_merge([
        'user_id' => $user->id,
        'pen_name' => 'QA Test Author',
        'bkash_number' => '01711223344',
        'nid_number' => '1990123456789',
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ], $authorOverrides));

    return [$user, $author];
}

it('AUTHOR-001: rejects paid books with price <= 0 on both web and API while allowing genuinely free books', function (): void {
    [$user, $author] = createQaAuthor();

    // Web: is_free unchecked + price 0 -> validation error
    $this->actingAs($user, 'web')
        ->post('/author/books', [
            'title' => 'Zero Price Paid Book',
            'book_type' => 'ebook',
            'price_bdt_decimal' => '0',
            'is_free' => '0',
        ])
        ->assertSessionHasErrors(['price_bdt_decimal']);

    // API: is_free=false + price_bdt=0 -> 422 validation error
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/author/books', [
            'title' => 'Zero Price Paid API Book',
            'book_type' => 'ebook',
            'price_bdt' => 0,
            'is_free' => false,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['price_bdt']);

    // Free book with is_free=true + price 0 succeeds
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/author/books', [
            'title' => 'Legit Free Book',
            'book_type' => 'ebook',
            'price_bdt' => 0,
            'is_free' => true,
        ])
        ->assertCreated();
});

it('AUTHOR-004: formats zero money balances as ৳0.00 (never Free) on dashboard, earnings, payouts, and wallet', function (): void {
    [$user, $author] = createQaAuthor();

    expect(BnNumeral::formatMoney(0, false))->toBe('৳0.00');
    expect(BnNumeral::formatMoney(0, true))->toBe('৳০.০০');
    expect(BnNumeral::formatBookPrice(0, true, false))->toBe('Free');

    $this->actingAs($user, 'web')
        ->get('/author/dashboard')
        ->assertOk()
        ->assertSee('৳0.00');

    $this->actingAs($user, 'web')
        ->get('/author/earnings')
        ->assertOk()
        ->assertSee('৳0.00');

    $this->actingAs($user, 'web')
        ->get('/author/payouts')
        ->assertOk()
        ->assertSee('৳0.00');

    $this->actingAs($user, 'web')
        ->get('/wallet')
        ->assertOk()
        ->assertSee('৳0.00');
});

it('AUTHOR-002, AUTHOR-003, AUTHOR-005, AUTHOR-007: serves all Author Studio screens (200) and blocks non-authors (403)', function (): void {
    [$user, $author] = createQaAuthor();
    $audioBook = Book::factory()->create([
        'author_id' => $author->id,
        'title' => 'QA Audio Book',
        'book_type' => 'audiobook',
        'price_bdt' => 15000,
        'is_free' => false,
        'status' => 'draft',
    ]);
    BookChapter::factory()->create([
        'book_id' => $audioBook->id,
        'chapter_number' => 1,
        'title' => 'Audio Ch 1',
        'audio_path' => 'books/qa/ch1.mp3',
        'audio_duration_seconds' => 180,
    ]);

    foreach ([
        '/author/books',
        '/author/books/create',
        '/author/analytics',
        '/author/reviews',
        '/author/pool',
        '/author/audio',
        '/author/print-copies',
        '/author/settings',
        '/author/tax-kyc',
    ] as $url) {
        $this->actingAs($user, 'web')->get($url)->assertOk();
    }

    // Create form explains Step 1 -> Step 2 Direct-to-R2 upload flow (AUTHOR-005).
    $this->actingAs($user, 'web')
        ->get('/author/books/create')
        ->assertSee('Step 1 of 2')
        ->assertSee('Direct-to-R2');

    // Audio page renders chapter list and <audio> preview player without exposing raw audio_path (AUTHOR-007).
    $this->actingAs($user, 'web')
        ->get('/author/audio')
        ->assertSee('QA Audio Book')
        ->assertSee('Audio Ch 1')
        ->assertSee('<audio', false)
        ->assertDontSee('books/qa/ch1.mp3');

    // Non-author reader gets 403 on Author Studio routes (RBAC intact).
    $reader = User::factory()->create(['status' => 'active']);
    $reader->syncRoles(['reader']);
    $this->actingAs($reader, 'web')->get('/author/books')->assertForbidden();
    $this->actingAs($reader, 'web')->get('/author/analytics')->assertForbidden();
});

it('AUTHOR-006: masks bKash number on payouts/settings and updates it with confirmation and audit log', function (): void {
    [$user, $author] = createQaAuthor(['bkash_number' => '01711223344']);

    $this->actingAs($user, 'web')
        ->get('/author/payouts')
        ->assertOk()
        ->assertSee('017•••••344')
        ->assertDontSee('01711223344');

    // Missing confirmation checkbox rejected.
    $this->actingAs($user, 'web')
        ->put('/author/settings/bkash', [
            'bkash_number' => '01855667788',
            'bkash_number_confirmation' => '01855667788',
        ])
        ->assertSessionHasErrors(['confirm_bkash_change']);

    // Confirmed update succeeds and writes audit_logs.
    $this->actingAs($user, 'web')
        ->put('/author/settings/bkash', [
            'bkash_number' => '01855667788',
            'bkash_number_confirmation' => '01855667788',
            'confirm_bkash_change' => '1',
        ])
        ->assertRedirect();

    expect($author->fresh()->bkash_number)->toBe('01855667788')
        ->and(AuditLog::query()->where('action', 'author.bkash_updated')->where('subject_id', $author->id)->exists())->toBeTrue();
});

it('AUTHOR-008, AUTHOR-009, AUTHOR-010, AUTHOR-011, AUTHOR-013: handles /bn/author redirect, BN dashboard labels, NID required hint, branded 404, and clear header digits button', function (): void {
    [$user] = createQaAuthor();

    // AUTHOR-009: /bn/author/dashboard sets locale=bn on user + cookie and redirects to /author/dashboard
    $this->actingAs($user, 'web')
        ->get('/bn/author/dashboard')
        ->assertRedirect('/author/dashboard')
        ->assertCookie('learnvow_locale', 'bn');

    // AUTHOR-010: BN dashboard shows distinct Today vs Month labels and localized sales count
    $this->actingAs($user->fresh(), 'web')
        ->get('/author/dashboard')
        ->assertOk()
        ->assertSee('আজকের বিক্রি')
        ->assertSee('এই মাসের বিক্রি')
        ->assertSee('০টি বিক্রি')
        ->assertSee('পেআউট →')
        ->assertDontSee('0 sales');

    // AUTHOR-011: /become-author marks NID upload as required with hint
    $reader = User::factory()->create(['status' => 'active']);
    $reader->syncRoles(['reader']);
    $this->actingAs($reader, 'web')
        ->get('/become-author')
        ->assertOk()
        ->assertSee('Required — JPG, PNG, or PDF (max 5 MB).');

    // AUTHOR-008: missing author book edit returns branded 404
    $this->actingAs($user, 'web')
        ->get('/author/books/999999/edit')
        ->assertNotFound()
        ->assertSee('LearnVow')
        ->assertSee('ত্রুটি ৪০৪');

    // AUTHOR-013: BN homepage hero subtitle is complete and header digits button has clear label
    $this->get('/bn')
        ->assertOk()
        ->assertSee('সব ইবুক ও অডিওবুক পড়ুন')
        ->assertSee('সংখ্যা: 123');
});
