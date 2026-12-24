<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Category;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use App\Services\EntitlementService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Storage::fake('r2');
});

function readerAuditBook(array $overrides = [], int $chapterCount = 4): Book
{
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create();

    $book = Book::factory()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => false,
        'price_bdt' => 15000,
        'sample_percent' => 25,
    ], $overrides));

    for ($i = 1; $i <= $chapterCount; $i++) {
        BookChapter::factory()->create([
            'book_id' => $book->id,
            'chapter_number' => $i,
            'title' => "অধ্যায় {$i}",
            'title_en' => "Chapter {$i}",
            'slug' => "chapter-{$i}",
            'content_html' => "<h2>অধ্যায় {$i}</h2><p>বাংলা পাঠ।</p>",
            'word_count' => 400,
        ]);
    }

    return $book->fresh(['chapters', 'author']);
}

function readerAuditUser(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'email_verified_at' => now(),
    ], $overrides));
    $user->assignRole('reader');

    return $user;
}

function readerAuditGrantPurchase(User $user, Book $book): UserBook
{
    // An entitlement is live while it is neither revoked nor expired; user_books has no
    // status column, which is what makes a purchase permanent by default.
    return UserBook::factory()->create([
        'user_id' => $user->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
        'expires_at' => null,
        'revoked_at' => null,
    ]);
}

/**
 * Roles doc, edge case 5: "A book is rejected / removed: readers who bought it keep access
 * (they paid for it). New sales stop."
 *
 * EntitlementService used to answer the status question before the ownership question, so the
 * moment a book left `published` every buyer resolved to `none`. The reader's own library went
 * on listing the book and its Read button went on pointing at /reader/{slug}, which then 404'd:
 * a reader who had paid was told, by the page listing their purchase, that it did not exist.
 */
it('leaves a paid-for book in the buyer\'s hands when it is taken down or rejected', function (): void {
    $buyer = readerAuditUser();
    $book = readerAuditBook();
    readerAuditGrantPurchase($buyer, $book);

    $entitlements = app(EntitlementService::class);

    foreach (['published', 'taken_down', 'rejected'] as $status) {
        $book->forceFill(['status' => $status])->save();
        $fresh = Book::query()->findOrFail($book->id);

        expect($entitlements->resolve($buyer->fresh(), $fresh))
            ->toBe(EntitlementService::ACCESS_OWNED, "buyer lost access at status={$status}");

        $this->actingAs($buyer)
            ->get("/reader/{$book->slug}")
            ->assertOk();

        // The chapter beyond the sample boundary is the one a buyer is paying for.
        $this->actingAs($buyer)
            ->getJson("/api/v1/books/{$book->slug}/chapters/4")
            ->assertOk()
            ->assertJsonPath('chapter.mode', 'full');
    }
});

it('keeps the taken-down book reachable from the library that still lists it', function (): void {
    $buyer = readerAuditUser();
    $book = readerAuditBook();
    readerAuditGrantPurchase($buyer, $book);

    $book->forceFill(['status' => 'taken_down'])->save();

    $library = $this->actingAs($buyer)->get('/library')->assertOk();
    // Listing it and then 404ing the link is the specific contradiction this guards.
    $library->assertSee($book->slug, false);

    $this->actingAs($buyer)->get("/reader/{$book->slug}")->assertOk();
    $this->actingAs($buyer)->get("/reader/{$book->slug}/notebook")->assertOk();
});

it('gives nobody else a way into a taken-down book', function (): void {
    $book = readerAuditBook();
    $buyer = readerAuditUser();
    readerAuditGrantPurchase($buyer, $book);

    $stranger = readerAuditUser();

    // Premium is access to the live catalogue, so it ends when the book leaves it.
    $subscriber = readerAuditUser(['plan' => 'premium']);
    $plan = SubscriptionPlan::factory()->create();
    Subscription::factory()->create([
        'user_id' => $subscriber->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->addDays(28),
    ]);
    $subscribed = readerAuditBook(['is_subscription_included' => true]);

    $entitlements = app(EntitlementService::class);

    expect($entitlements->resolve($subscriber->fresh(), $subscribed))
        ->toBe(EntitlementService::ACCESS_PREMIUM);

    $book->forceFill(['status' => 'taken_down'])->save();
    $subscribed->forceFill(['status' => 'taken_down'])->save();

    expect($entitlements->resolve($stranger->fresh(), Book::query()->findOrFail($book->id)))
        ->toBe(EntitlementService::ACCESS_NONE);
    expect($entitlements->resolve($subscriber->fresh(), Book::query()->findOrFail($subscribed->id)))
        ->toBe(EntitlementService::ACCESS_NONE);
    expect($entitlements->resolve(null, Book::query()->findOrFail($book->id)))
        ->toBe(EntitlementService::ACCESS_NONE);

    $this->actingAs($stranger)->get("/reader/{$book->slug}")->assertNotFound();
    $this->actingAs($subscriber)->get("/reader/{$subscribed->slug}")->assertNotFound();
    $this->get("/reader/{$book->slug}")->assertNotFound();
});

it('stops new sales of a taken-down book even though its buyers keep reading', function (): void {
    $book = readerAuditBook();
    $buyer = readerAuditUser();
    readerAuditGrantPurchase($buyer, $book);
    $shopper = readerAuditUser();

    $book->forceFill(['status' => 'taken_down'])->save();

    // Keeping a purchase and selling a new one are different questions.
    expect($shopper->can('buy', Book::query()->findOrFail($book->id)))->toBeFalse();
    $this->actingAs($shopper)->get("/checkout/books/{$book->slug}")->assertNotFound();

    $this->actingAs($buyer)->get("/reader/{$book->slug}")->assertOk();
});

it('still takes a taken-down book away from a banned buyer', function (): void {
    $buyer = readerAuditUser();
    $book = readerAuditBook();
    readerAuditGrantPurchase($buyer, $book);

    $book->forceFill(['status' => 'taken_down'])->save();
    $buyer->forceFill(['status' => 'banned'])->save();

    // A blocked account loses everything, purchase or not (roles doc, edge case 7).
    expect(app(EntitlementService::class)->resolve($buyer->fresh(), Book::query()->findOrFail($book->id)))
        ->toBe(EntitlementService::ACCESS_NONE);
});

it('keeps a reader\'s place in a Premium book after the subscription lapses', function (): void {
    // Roles doc, edge case 2: the reader keeps the place/bookmark but cannot open the book again.
    $reader = readerAuditUser(['plan' => 'premium']);
    $book = readerAuditBook(['is_subscription_included' => true]);

    $plan = SubscriptionPlan::factory()->create();
    $subscription = Subscription::factory()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDays(10),
        'ends_at' => now()->addDays(20),
    ]);

    $this->actingAs($reader)->postJson('/api/v1/reading-progress', [
        'book_id' => $book->id,
        'chapter_number' => 3,
        'cfi' => 'epubcfi(/6/8!/4/2/2)',
        'percent' => 55,
    ])->assertSuccessful();

    $subscription->forceFill(['status' => 'expired', 'ends_at' => now()->subDay()])->save();
    $reader->forceFill(['plan' => 'free'])->save();

    expect(app(EntitlementService::class)->resolve($reader->fresh(), $book))
        ->toBe(EntitlementService::ACCESS_SAMPLE);

    $progress = ReadingProgress::query()
        ->where('user_id', $reader->id)
        ->where('book_id', $book->id)
        ->first();

    expect($progress)->not->toBeNull()
        ->and($progress->cfi)->toBe('epubcfi(/6/8!/4/2/2)');
});

/**
 * Mobile-first means the touch targets are biggest on the smallest screen. The reader's own
 * chapter buttons were `min-h-10 sm:min-h-11` — 40px on a phone, growing to 44px on a desktop
 * that has a mouse — which is the rule upside down.
 */
it('gives every reader control a 48px touch target on a phone', function (): void {
    $reader = readerAuditUser();
    $book = readerAuditBook(['is_free' => true, 'price_bdt' => 0]);

    $pages = [
        "/reader/{$book->slug}",
        "/reader/{$book->slug}/notebook",
        '/library',
        '/wishlist',
        '/collections',
        '/notifications',
        '/offline-library',
    ];

    foreach ($pages as $page) {
        $html = $this->actingAs($reader)->get($page)->assertOk()->getContent();

        // Only script and style come out, because their contents are not markup. The whole
        // rest of the document is checked, shared chrome included.
        //
        // Two narrower versions of this check were written first and both had a blind spot on
        // the one page that matters most. Scoping to <main> missed the reader toolbar, because
        // <main id="reader-stage"> is only the text surface. Stripping <footer> then missed
        // the chapter buttons, which live in the reader's footer. Each passed while the
        // controls it was meant to protect were 40px, so the scope is now the page.
        $body = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html);

        // str_contains, not expect()->not->toContain(): toContain takes varargs, so a
        // message passed as a second argument becomes a second needle and the negated
        // assertion then passes as soon as that message is absent — which it always is.
        expect(str_contains($body, 'min-h-10'))->toBeFalse(
            "{$page} still has a 40px tap target; the design calls for 48dp on mobile"
        );
        expect(str_contains($body, 'min-w-10'))->toBeFalse(
            "{$page} still has a 40px-wide tap target"
        );
    }
});

it('does not shrink the reader\'s chapter buttons on the smallest screen', function (): void {
    $reader = readerAuditUser();
    $book = readerAuditBook(['is_free' => true, 'price_bdt' => 0]);

    $html = $this->actingAs($reader)->get("/reader/{$book->slug}")->assertOk()->getContent();

    foreach (['btn-prev-chapter', 'btn-next-chapter'] as $id) {
        expect($html)->toMatch('/id="'.$id.'"[^>]*class="min-h-12\b/');
    }
});
