<?php

use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\Category;
use App\Models\PrintOrder;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Storage::fake('r2');
});

/** @return array{0: User, 1: Author} */
function authorAuditAuthor(string $status = 'approved'): array
{
    $user = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $user->assignRole($status === 'approved' ? ['reader', 'author'] : ['reader']);

    $author = Author::factory()->create([
        'user_id' => $user->id,
        'status' => $status,
        'revenue_share_pct' => 80,
    ]);

    return [$user->fresh(), $author];
}

function authorAuditBook(Author $author, array $overrides = []): Book
{
    return Book::factory()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => Category::factory()->create()->id,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'is_free' => false,
        'price_bdt' => 20000,
    ], $overrides));
}

/**
 * Roles doc: an author "cannot see other authors' sales/earnings" and may only edit own books.
 * The ownership guard lives in AuthorStudioService, not in the controllers, so these walk the
 * HTTP surface to prove the guard is actually reached on every route that takes a book.
 */
it('keeps one author out of another author\'s books', function (): void {
    [$userA, $authorA] = authorAuditAuthor();
    [, $authorB] = authorAuditAuthor();

    $bookB = authorAuditBook($authorB, ['status' => 'draft']);

    $this->actingAs($userA, 'web')->get("/author/books/{$bookB->id}/edit")->assertForbidden();

    $this->actingAs($userA, 'web')
        ->put("/author/books/{$bookB->id}", [
            'title' => 'ছিনতাই করা শিরোনাম',
            'book_type' => 'ebook',
            'price_bdt_decimal' => '10.00',
        ])
        ->assertForbidden();

    $this->actingAs($userA, 'web')->post("/author/books/{$bookB->id}/submit")->assertForbidden();

    // The book must be untouched, not merely the response refused.
    expect($bookB->fresh()->title)->not->toBe('ছিনতাই করা শিরোনাম')
        ->and($bookB->fresh()->status)->toBe('draft');
});

it('keeps one author out of another author\'s money', function (): void {
    [$userA, $authorA] = authorAuditAuthor();
    [, $authorB] = authorAuditAuthor();

    $bookB = authorAuditBook($authorB);

    AuthorEarning::factory()->create([
        'author_id' => $authorB->id,
        'book_id' => $bookB->id,
        'source' => 'book_sale',
        'gross_poisha' => 20000,
        'fee_poisha' => 400,
        'share_pct' => 80,
        'net_poisha' => 15680,
        'status' => 'available',
    ]);

    $payoutB = AuthorPayout::factory()->create([
        'author_id' => $authorB->id,
        'amount_poisha' => 60000,
        'status' => 'requested',
    ]);

    // Author A's own earnings page must not contain author B's figures.
    $earnings = $this->actingAs($userA, 'web')->get('/author/earnings')->assertOk();
    $earnings->assertDontSee($bookB->title, false);

    Sanctum::actingAs($userA);
    $this->getJson('/api/v1/author/earnings')
        ->assertOk()
        ->assertJsonMissing(['book_id' => $bookB->id]);

    // And B's payout statement is not downloadable by A.
    $this->actingAs($userA, 'web')
        ->get("/author/payouts/{$payoutB->id}/statement")
        ->assertForbidden();
});

it('keeps one author out of another author\'s promotions', function (): void {
    [$userA] = authorAuditAuthor();
    [, $authorB] = authorAuditAuthor();

    $bookB = authorAuditBook($authorB);
    $promotionB = AuthorPromotion::factory()->create([
        'author_id' => $authorB->id,
        'book_id' => $bookB->id,
        'status' => 'active',
    ]);

    $this->actingAs($userA, 'web')
        ->post("/author/promotions/{$promotionB->id}/cancel")
        ->assertForbidden();

    expect($promotionB->fresh()->status)->toBe('active');
});

/**
 * Roles doc: an author "cannot approve own books" — only Admin publishes. The author's own
 * route to the shelf is draft -> in_review, and nothing they send may shortcut it.
 */
it('never lets an author publish a book themselves', function (): void {
    [$user, $author] = authorAuditAuthor();
    $category = Category::factory()->create();

    $this->actingAs($user, 'web')->post('/author/books', [
        'title' => 'নতুন পাণ্ডুলিপি',
        'book_type' => 'ebook',
        'price_bdt_decimal' => '150.00',
        'category_id' => $category->id,
        'sample_percent' => 10,
        'accept_author_contract' => '1',
        // Everything below is an attempt to arrive already published.
        'status' => 'published',
        'published_at' => now()->subDay()->toDateTimeString(),
        'submit_for_review' => '1',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $book = Book::query()->where('author_id', $author->id)->latest('id')->firstOrFail();

    expect($book->status)->toBe('in_review')
        ->and($book->published_at)->toBeNull();
});

it('never lets an author raise their own revenue share', function (): void {
    [$user, $author] = authorAuditAuthor();

    $this->actingAs($user, 'web')->put('/author/settings', [
        'pen_name' => 'নতুন নাম',
        'revenue_share_pct' => 100,
        'status' => 'approved',
    ])->assertRedirect();

    expect($author->fresh()->revenue_share_pct)->toBe(80);

    Sanctum::actingAs($user);
    $this->getJson('/api/v1/author/dashboard')
        ->assertOk()
        ->assertJsonPath('author.revenue_share_pct', 80);
});

/**
 * Roles doc: an author "cannot see readers' personal data". A print order carries the buyer's
 * name, phone and full shipping address, and the author's print-copies screen is the one place
 * an author is shown rows from that table.
 */
it('shows an author their print orders without the buyer\'s name, phone or address', function (): void {
    [$user, $author] = authorAuditAuthor();
    $book = authorAuditBook($author);

    $buyer = User::factory()->create(['status' => 'active', 'name' => 'ক্রেতা রহমান']);
    $buyer->assignRole('reader');

    PrintOrder::factory()->create([
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'quantity' => 2,
        'status' => 'pending',
        'shipping_name' => 'ক্রেতা রহমান',
        'shipping_phone' => '01799001122',
        'shipping_address' => '১২/বি, ধানমন্ডি, ঢাকা',
        'shipping_city' => 'Dhaka',
    ]);

    $response = $this->actingAs($user, 'web')->get('/author/print-copies')->assertOk();

    $response->assertSee($book->title, false);

    // Not merely absent from the markup: never loaded. A column the query does not select
    // cannot be leaked later by a stray dump or a new table row somebody adds to the view.
    $loaded = $response->viewData('printOrders')->first()->getAttributes();
    expect(array_keys($loaded))->not->toContain('shipping_name')
        ->and(array_keys($loaded))->not->toContain('shipping_phone')
        ->and(array_keys($loaded))->not->toContain('shipping_address')
        ->and(array_keys($loaded))->not->toContain('user_id');
    foreach (['ক্রেতা রহমান', '01799001122', '১২/বি, ধানমন্ডি, ঢাকা'] as $private) {
        expect(str_contains($response->getContent(), $private))->toBeFalse(
            "print-copies leaked buyer data: {$private}"
        );
    }
});

/**
 * Roles doc: Author is "an ADD-ON role on the same Reader account". A pending applicant can
 * still read, and approval must not cost them their library.
 */
it('leaves a pending applicant their reader account while withholding the studio', function (): void {
    [$pendingUser] = authorAuditAuthor('pending');

    $this->actingAs($pendingUser, 'web')->get('/author/dashboard')->assertForbidden();
    $this->actingAs($pendingUser, 'web')->get('/author/books/create')->assertForbidden();

    // Still a reader, with the reader surfaces intact.
    $this->actingAs($pendingUser, 'web')->get('/library')->assertOk();
    $this->actingAs($pendingUser, 'web')->get('/wallet')->assertOk();
    expect($pendingUser->hasRole('reader'))->toBeTrue();
});

it('still lets an approved author read as a reader', function (): void {
    [$user] = authorAuditAuthor();

    // One person, one account, two hats: the studio must not displace the library.
    $this->actingAs($user, 'web')->get('/author/dashboard')->assertOk();
    $this->actingAs($user, 'web')->get('/library')->assertOk();
    $this->actingAs($user, 'web')->get('/wallet')->assertOk();
    expect($user->hasRole('reader'))->toBeTrue();
});

/**
 * Design rule: 48dp tap targets, mobile-first. The reader audit found the same class of bug, so
 * this walks every Author Studio screen rather than sampling.
 *
 * str_contains, not expect()->not->toContain($needle, $message): toContain takes varargs, so a
 * message passed as a second argument becomes a second needle and the negated assertion then
 * passes as soon as that message is absent — which it always is.
 */
it('gives every Author Studio control a 48px touch target on a phone', function (): void {
    [$user, $author] = authorAuditAuthor();
    authorAuditBook($author);

    $screens = [
        '/author/dashboard', '/author/books', '/author/books/create', '/author/analytics',
        '/author/reviews', '/author/earnings', '/author/payouts', '/author/pool',
        '/author/print-copies', '/author/promotions', '/author/settings', '/author/tax-kyc',
        '/author/audio',
    ];

    foreach ($screens as $screen) {
        $html = $this->actingAs($user, 'web')->get($screen)->assertOk()->getContent();
        $markup = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html);

        expect(str_contains($markup, 'min-h-10'))->toBeFalse(
            "{$screen} still has a 40px tap target; the design calls for 48dp on mobile"
        );
        expect(str_contains($markup, 'min-w-10'))->toBeFalse(
            "{$screen} still has a 40px-wide tap target"
        );
    }
});

it('keeps the reader switch in the studio nav at 48px', function (): void {
    [$user] = authorAuditAuthor();

    // Shared partial: a regression here shrinks a control on all thirteen screens at once.
    $this->actingAs($user, 'web')->get('/author/dashboard')->assertOk()
        ->assertSee('min-h-12 px-3.5 inline-flex items-center rounded-full', false);
});
