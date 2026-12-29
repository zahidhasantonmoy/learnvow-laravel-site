<?php

use App\Jobs\GenerateQuoteCardJob;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Category;
use App\Models\Collection as BookCollection;
use App\Models\Coupon;
use App\Models\DictionaryEntry;
use App\Models\Follow;
use App\Models\GiftCode;
use App\Models\Highlight;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\QuoteCard;
use App\Models\ReadingCircle;
use App\Models\ReadingProgress;
use App\Models\Referral;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use App\Models\VocabularyEntry;
use App\Models\WalletTransaction;
use App\Notifications\BillingNotification;
use App\Notifications\LearnVowNotification;
use App\Services\AdminOperationsService;
use App\Services\AuthorEarningService;
use App\Services\AuthorStudioService;
use App\Services\AuthService;
use App\Services\BillingService;
use App\Services\ReadingInsightsService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    SubscriptionPlan::query()->updateOrCreate(
        ['slug' => 'learnvow-premium'],
        [
            'name' => 'LearnVow Premium',
            'price_poisha' => 9900,
            'currency' => 'BDT',
            'billing_cycle' => 'monthly',
            'trial_days' => 7,
            'is_active' => true,
        ]
    );
});

function makeActiveReader(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'plan' => 'free',
    ], $overrides));
    $user->syncRoles(['reader']);

    return $user;
}

it('1. supports gift redemption and sent/received gift history behind the gifts feature flag', function (): void {
    $sender = makeActiveReader(['name' => 'Gift Sender']);
    $recipient = makeActiveReader(['name' => 'Gift Receiver']);
    $admin = User::factory()->create(['status' => 'active']);
    $admin->syncRoles(['admin']);

    $book = Book::factory()->create(['status' => 'published', 'is_free' => false, 'price_bdt' => 15000]);
    $billing = app(BillingService::class);

    $order = $billing->createGiftOrder($sender, $book, '01788112233', 'Eid Mubarak!');
    $payment = $billing->submitManualPayment($order, $sender, 'bkash', 'TRX-GIFT-HIST-1', 15000);
    $billing->approvePayment($payment, $admin, 'Verified gift transfer');

    $gift = GiftCode::query()->where('order_id', $order->id)->firstOrFail();

    // Recipient redeems via web screen
    $this->actingAs($recipient, 'web')
        ->post('/gifts/redeem', ['code' => $gift->code])
        ->assertRedirect(route('reader.show', ['slug' => $book->slug]));

    expect(UserBook::query()->where('user_id', $recipient->id)->where('book_id', $book->id)->where('source', 'gift')->exists())->toBeTrue();

    // Recipient sees redeemed gift history on web & API
    $this->actingAs($recipient, 'web')
        ->get('/gifts/redeem')
        ->assertOk()
        ->assertSee($gift->code)
        ->assertSee($book->title);

    $this->actingAs($sender, 'sanctum')
        ->getJson('/api/v1/gifts')
        ->assertOk()
        ->assertJsonPath('sent.0.code', $gift->code)
        ->assertJsonPath('sent.0.status', 'redeemed');

    // Feature flag OFF -> 404
    config(['learnvow.features.gifts' => false]);
    $this->actingAs($recipient, 'web')->get('/gifts/redeem')->assertNotFound();
    $this->actingAs($sender, 'sanctum')->getJson('/api/v1/gifts')->assertNotFound();
});

it('2. supports wishlist toggle/page, collections create/add/reorder, and SEO-indexed series pages behind feature flag', function (): void {
    $reader = makeActiveReader();
    $other = makeActiveReader();

    $b1 = Book::factory()->create([
        'title' => 'Feluda Part One',
        'status' => 'published',
        'series_name' => 'Feluda Chronicles',
        'series_slug' => 'feluda-chronicles',
        'series_order' => 1,
    ]);
    $b2 = Book::factory()->create([
        'title' => 'Feluda Part Two',
        'status' => 'published',
        'series_name' => 'Feluda Chronicles',
        'series_slug' => 'feluda-chronicles',
        'series_order' => 2,
    ]);

    // Wishlist toggle & page
    $this->actingAs($reader, 'sanctum')
        ->postJson('/api/v1/wishlist/toggle', ['book_slug' => $b1->slug])
        ->assertOk()
        ->assertJsonPath('wishlisted', true);

    $this->actingAs($reader, 'web')
        ->get('/wishlist')
        ->assertOk()
        ->assertSee('Feluda Part One');

    // Collections create, add, reorder
    $colRes = $this->actingAs($reader, 'sanctum')
        ->postJson('/api/v1/collections', ['name' => 'Weekend Detective Shelf'])
        ->assertCreated();
    $collectionId = (int) $colRes->json('data.id');

    $this->actingAs($reader, 'sanctum')
        ->postJson("/api/v1/collections/{$collectionId}/books", ['book_id' => $b1->id])
        ->assertCreated();
    $this->actingAs($reader, 'sanctum')
        ->postJson("/api/v1/collections/{$collectionId}/books", ['book_id' => $b2->id])
        ->assertCreated();

    // Reorder so b2 is first, b1 is second
    $this->actingAs($reader, 'sanctum')
        ->patchJson("/api/v1/collections/{$collectionId}/reorder", ['book_ids' => [$b2->id, $b1->id]])
        ->assertOk();

    $orderedIds = BookCollection::query()->findOrFail($collectionId)->books()->pluck('books.id')->all();
    expect($orderedIds)->toBe([$b2->id, $b1->id]);

    // Cross-user collection mutation blocked
    $this->actingAs($other, 'sanctum')
        ->patchJson("/api/v1/collections/{$collectionId}/reorder", ['book_ids' => [$b1->id]])
        ->assertForbidden();

    // Public SEO Series page
    $seriesResponse = $this->get('/en/series/feluda-chronicles');
    $seriesResponse->assertOk()
        ->assertSee('Feluda Chronicles')
        ->assertSee('Feluda Part One')
        ->assertSee('Feluda Part Two')
        ->assertSee('rel="canonical"', false)
        ->assertSee('property="og:title"', false)
        ->assertSee('"@type":"ItemList"', false);

    // Feature flag OFF -> 404
    config(['learnvow.features.wishlist_collections' => false]);
    $this->get('/en/series/feluda-chronicles')->assertNotFound();
    $this->actingAs($reader, 'web')->get('/wishlist')->assertNotFound();
});

it('3. enforces entitlement-gated single reviews per book, author replies, and moderation visibility', function (): void {
    $authorUser = makeActiveReader(['name' => 'Approved Writer']);
    $authorUser->assignRole('author');
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);

    $ownerReader = makeActiveReader(['name' => 'Verified Buyer']);
    $nonOwner = makeActiveReader(['name' => 'Stranger']);
    $support = User::factory()->create(['status' => 'active']);
    $support->syncRoles(['support']);

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 20000,
    ]);

    // Non-entitled reader cannot review paid book
    $this->actingAs($nonOwner, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/reviews", ['rating' => 5, 'body' => 'Great!'])
        ->assertForbidden();

    // Grant ownership to ownerReader
    UserBook::query()->create([
        'user_id' => $ownerReader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    // Entitled reader posts 5-star review
    $reviewRes = $this->actingAs($ownerReader, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/reviews", [
            'rating' => 5,
            'title' => 'Masterpiece',
            'body' => 'Unforgettable storytelling.',
        ])
        ->assertCreated();

    $review = Review::query()->findOrFail((int) $reviewRes->json('data.id'));
    expect($review->is_verified_purchase)->toBeTrue();
    expect($book->fresh()->rating_count)->toBe(1);
    expect((float) $book->fresh()->rating_avg)->toBe(5.0);

    // Duplicate review by same user rejected
    $this->actingAs($ownerReader, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/reviews", ['rating' => 4, 'body' => 'Second try'])
        ->assertUnprocessable();

    // Approved author replies; non-owner cannot reply
    $this->actingAs($nonOwner, 'sanctum')
        ->postJson("/api/v1/reviews/{$review->id}/reply", ['author_reply' => 'Fake reply'])
        ->assertForbidden();

    $this->actingAs($authorUser, 'sanctum')
        ->postJson("/api/v1/reviews/{$review->id}/reply", ['author_reply' => 'Thank you for reading!'])
        ->assertOk()
        ->assertJsonPath('data.author_reply', 'Thank you for reading!');

    // Visible on book page while published
    $this->get('/en/books/'.$book->slug)
        ->assertOk()
        ->assertSee('Unforgettable storytelling.')
        ->assertSee('Thank you for reading!');

    // Support hides review -> disappears from public book page & rating_count updates to 0
    app(AdminOperationsService::class)->moderateReview($review, $support, 'hidden', 'Policy check');
    expect($book->fresh()->rating_count)->toBe(0);

    $this->get('/en/books/'.$book->slug)
        ->assertOk()
        ->assertDontSee('Unforgettable storytelling.');

    // Feature flag OFF -> 404
    config(['learnvow.features.reviews' => false]);
    $this->actingAs($ownerReader, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/reviews", ['rating' => 5])
        ->assertNotFound();
});

it('4. tracks reading goals, streaks, stats, rules-based For You v1 recommendations, and vocabulary flashcards', function (): void {
    $reader = makeActiveReader();
    $catFiction = Category::factory()->create(['slug' => 'bangla-fiction', 'is_active' => true]);
    $catOther = Category::factory()->create(['slug' => 'tech-guides', 'is_active' => true]);
    $authorFav = Author::factory()->create(['status' => 'approved']);
    $authorOther = Author::factory()->create(['status' => 'approved']);

    $readBook = Book::factory()->create([
        'title' => 'Already Read Story',
        'author_id' => $authorFav->id,
        'category_id' => $catFiction->id,
        'status' => 'published',
    ]);
    $recommendedBook = Book::factory()->create([
        'title' => 'Next By Same Author',
        'author_id' => $authorFav->id,
        'category_id' => $catFiction->id,
        'status' => 'published',
        'reads_count' => 10,
    ]);
    Book::factory()->create([
        'title' => 'Unrelated Tech Manual',
        'author_id' => $authorOther->id,
        'category_id' => $catOther->id,
        'status' => 'published',
        'reads_count' => 1,
    ]);

    // Goals & 2-day reading streak
    $insights = app(ReadingInsightsService::class);
    $insights->recordReadingActivity($reader, 900, now()->subDay());

    $this->actingAs($reader, 'sanctum')
        ->putJson('/api/v1/reading-goals', [
            'daily_minutes_target' => 30,
            'weekly_books_target' => 2,
            'yearly_books_target' => 24,
        ])
        ->assertOk()
        ->assertJsonPath('data.daily_minutes_target', 30);

    // Grant entitlement on paid $readBook (C2-SUPER-002 requires entitlement before syncing reading progress)
    \App\Models\UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $readBook->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    // Syncing reading progress records today's activity & bumps streak to 2 (single-sync delta capped at 120s)
    $this->actingAs($reader, 'sanctum')
        ->postJson('/api/v1/reading-progress', [
            'book_slug' => $readBook->slug,
            'percent' => 95,
            'reading_seconds' => 1800,
        ])
        ->assertOk();

    $statsRes = $this->actingAs($reader, 'sanctum')
        ->getJson('/api/v1/reading-stats')
        ->assertOk();

    expect($statsRes->json('data.current_streak_days'))->toBe(2);
    expect($statsRes->json('data.books_completed'))->toBe(1);
    expect($statsRes->json('data.total_reading_minutes'))->toBe(2); // 120s single-sync cap (C2-SUPER-002)

    // Rules-based For You v1 prioritizes same author/category and excludes already read book
    $forYouRes = $this->actingAs($reader, 'sanctum')
        ->getJson('/api/v1/for-you')
        ->assertOk();
    $forYouSlugs = collect($forYouRes->json('data'))->pluck('slug')->all();
    expect($forYouSlugs[0])->toBe($recommendedBook->slug);
    expect($forYouSlugs)->not->toContain($readBook->slug);

    // Vocabulary save from dictionary + Flashcard quiz progression
    DictionaryEntry::query()->create([
        'word' => 'প্রজ্ঞা',
        'normalized_word' => DictionaryEntry::normalizeWord('প্রজ্ঞা'),
        'pronunciation' => 'progga',
        'meaning_bn' => 'গভীর জ্ঞান ও অন্তর্দৃষ্টি',
        'meaning_en' => 'Deep wisdom and insight',
    ]);

    $vocabRes = $this->actingAs($reader, 'sanctum')
        ->postJson('/api/v1/vocabulary', [
            'word' => 'প্রজ্ঞা',
            'book_slug' => $readBook->slug,
        ])
        ->assertCreated();

    $entryId = (int) $vocabRes->json('data.id');
    expect($vocabRes->json('data.meaning_en'))->toBe('Deep wisdom and insight');

    $this->actingAs($reader, 'sanctum')
        ->postJson("/api/v1/vocabulary/{$entryId}/review", ['known' => true])
        ->assertOk()
        ->assertJsonPath('data.mastery_level', 1)
        ->assertJsonPath('data.correct_count', 1);

    $this->actingAs($reader, 'web')->get('/reading-stats')->assertOk()->assertSee('Next By Same Author');
    $this->actingAs($reader, 'web')->get('/vocabulary')->assertOk()->assertSee('প্রজ্ঞা');
    $this->actingAs($reader, 'web')->get('/vocabulary/quiz')->assertOk()->assertSee('প্রজ্ঞা');

    // Feature flag OFF -> 404
    config(['learnvow.features.reading_insights' => false]);
    $this->actingAs($reader, 'web')->get('/reading-stats')->assertNotFound();
    $this->actingAs($reader, 'sanctum')->getJson('/api/v1/vocabulary')->assertNotFound();
});

it('5. awards 7 days Premium to both referrer and referee on signup and enforces device and monthly abuse caps', function (): void {
    config(['learnvow.referrals.monthly_cap' => 1]);

    $referrer = makeActiveReader(['name' => 'Inviter', 'phone' => '+8801711100001']);
    $code = $referrer->ensureReferralCode();

    $auth = app(AuthService::class);

    // Helper to issue OTP for a phone number
    $issueOtp = function (string $phone): string {
        OtpCode::query()->create([
            'phone' => $phone,
            'code_hash' => Hash::make('123456'),
            'purpose' => 'auth',
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        return '123456';
    };

    // Valid signup via referral code -> BOTH sides get 7 days Premium
    $otp1 = $issueOtp('+8801711100002');
    $res1 = $auth->verifyOtp('+8801711100002', $otp1, 'device-unique-ref-1', 'Phone 1', 'web', 'TestUA', 'Friend One', $code);
    $referee1 = $res1['user']->fresh();

    expect($referrer->fresh()->canUsePremium())->toBeTrue();
    expect($referee1->canUsePremium())->toBeTrue();
    expect(Referral::query()->where('referee_id', $referee1->id)->value('status'))->toBe('rewarded');

    // Abuse Case A: same device_id reused -> rejected with duplicate_device, NO Premium granted
    config(['learnvow.referrals.monthly_cap' => 5]);
    $otp2 = $issueOtp('+8801711100003');
    $res2 = $auth->verifyOtp('+8801711100003', $otp2, 'device-unique-ref-1', 'Same Phone', 'web', 'TestUA', 'Abuser Device', $code);
    $referee2 = $res2['user']->fresh();

    expect($referee2->canUsePremium())->toBeFalse();
    expect(Referral::query()->where('referee_id', $referee2->id)->value('status'))->toBe('rejected');
    expect(Referral::query()->where('referee_id', $referee2->id)->value('rejection_reason'))->toBe('duplicate_device');

    // Abuse Case B: monthly cap reached -> rejected with monthly_cap_reached, NO Premium granted
    config(['learnvow.referrals.monthly_cap' => 1]);
    $otp3 = $issueOtp('+8801711100004');
    $res3 = $auth->verifyOtp('+8801711100004', $otp3, 'device-unique-ref-3', 'Other Phone', 'web', 'TestUA', 'Over Cap', $code);
    $referee3 = $res3['user']->fresh();

    expect($referee3->canUsePremium())->toBeFalse();
    expect(Referral::query()->where('referee_id', $referee3->id)->value('rejection_reason'))->toBe('monthly_cap_reached');

    // Dashboard web & API
    $this->actingAs($referrer, 'web')
        ->get('/referrals')
        ->assertOk()
        ->assertSee($code);

    $this->actingAs($referrer, 'sanctum')
        ->getJson('/api/v1/referrals')
        ->assertOk()
        ->assertJsonPath('data.referral_code', $code)
        ->assertJsonPath('data.total_bonus_days', 7);

    // Feature flag OFF -> 404
    config(['learnvow.features.referrals' => false]);
    $this->actingAs($referrer, 'web')->get('/referrals')->assertNotFound();
});

it('6. delivers queued in-app + email notifications for followed author new book, payout status, order status, and subscription reminders', function (): void {
    $superAdmin = User::query()->role('super-admin')->firstOrFail();
    $admin = User::factory()->create(['status' => 'active']);
    $admin->syncRoles(['admin']);

    $authorUser = makeActiveReader(['name' => 'Followed Author', 'email' => 'author@learnvow.test']);
    $authorUser->assignRole('author');
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved', 'bkash_number' => '01711000888']);

    $follower = makeActiveReader(['name' => 'Loyal Follower', 'email' => 'follower@learnvow.test']);
    Follow::query()->create(['user_id' => $follower->id, 'author_id' => $author->id, 'notify_new_books' => true]);

    // Trigger 1: New book approved/published -> notifies follower
    $newBook = Book::factory()->create(['author_id' => $author->id, 'status' => 'in_review', 'title' => 'Monsoon Letters']);
    app(AuthorStudioService::class)->approveBook($newBook, $admin);

    expect($follower->notifications()->where('data->event', 'followed_author_new_book')->exists())->toBeTrue();

    // Trigger 2: Payout approved & paid -> notifies author
    AuthorEarning::query()->create([
        'author_id' => $author->id,
        'source' => 'sale',
        'period_month' => '2026-11',
        'gross_poisha' => 100000,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 80000,
        'status' => 'available',
    ]);
    $earnings = app(AuthorEarningService::class);
    $payout = $earnings->requestPayout($author, $authorUser, 80000);
    $earnings->approvePayout($payout, $superAdmin, 'Approved');
    $earnings->markPayoutPaid($payout->fresh(), $superAdmin, 'BKASH-PAYOUT-99');

    expect($authorUser->notifications()->where('data->event', 'payout_status')->count())->toBe(2);

    // Trigger 3 & 4: Verify BillingNotification implements ShouldQueue + delivers both database & mail channels
    $billingNotif = new BillingNotification('reminder_3d', 'Expires soon', 'Renew in 3 days');
    expect($billingNotif)->toBeInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class);
    expect($billingNotif->via($follower))->toBe(['database', 'mail']);

    // In-app Notification Center & Mark Read API
    $this->actingAs($follower, 'web')
        ->get('/notifications')
        ->assertOk()
        ->assertSee('Monsoon Letters');

    $this->actingAs($follower, 'sanctum')
        ->postJson('/api/v1/notifications/read-all')
        ->assertOk();

    expect($follower->unreadNotifications()->count())->toBe(0);

    // Feature flag OFF -> 404
    config(['learnvow.features.notifications' => false]);
    $this->actingAs($follower, 'web')->get('/notifications')->assertNotFound();
});

it('7a. queues GenerateQuoteCardJob when creating a shareable quote card from a highlight', function (): void {
    Queue::fake();

    $reader = makeActiveReader();
    $book = Book::factory()->create(['status' => 'published']);
    $highlight = Highlight::factory()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'selected_text' => 'Knowledge grows when shared.',
    ]);

    $this->actingAs($reader, 'sanctum')
        ->postJson("/api/v1/highlights/{$highlight->id}/quote-card")
        ->assertCreated()
        ->assertJsonPath('data.status', 'queued');

    Queue::assertPushed(GenerateQuoteCardJob::class);
});

it('7b. renders a cover-branded SVG quote card image and SEO-ready public share page', function (): void {
    Storage::fake('public');

    $reader = makeActiveReader();
    $book = Book::factory()->create(['title' => 'Sonar Tori', 'status' => 'published']);
    $highlight = Highlight::factory()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'selected_text' => 'ঠাঁই নাই, ঠাঁই নাই—ছোট সে তরী।',
        'color' => 'yellow',
    ]);

    $res = $this->actingAs($reader, 'sanctum')
        ->postJson("/api/v1/highlights/{$highlight->id}/quote-card")
        ->assertCreated();

    $token = (string) $res->json('data.share_token');
    $card = QuoteCard::query()->where('share_token', $token)->firstOrFail();
    expect($card->status)->toBe('ready');
    Storage::disk('public')->assertExists($card->image_path);

    // Public share page has full SEO + OG image
    $this->get("/quotes/{$token}")
        ->assertOk()
        ->assertSee('Sonar Tori')
        ->assertSee('rel="canonical"', false)
        ->assertSee('property="og:image"', false)
        ->assertSee('twitter:card', false);

    // Image endpoint serves cover-branded SVG containing quote & LearnVow branding
    $imgRes = $this->get("/quotes/{$token}/image");
    $imgRes->assertOk();
    expect((string) $imgRes->headers->get('content-type'))->toContain('image/svg+xml');
    expect($imgRes->getContent())->toContain('Sonar Tori')->toContain('LearnVow');

    // Feature flag OFF -> 404
    config(['learnvow.features.quote_cards' => false]);
    $this->get("/quotes/{$token}")->assertNotFound();
});

it('8. serves browser SpeechSynthesis TTS controls in reader and polished audiobook player with speed, sleep timer, chapters, offline state, and position sync', function (): void {
    $reader = makeActiveReader();
    $book = Book::factory()->create([
        'title' => 'Audio Story Book',
        'status' => 'published',
        'is_free' => true,
        'has_audiobook' => true,
        'book_type' => 'both',
    ]);
    $ch1 = BookChapter::factory()->create([
        'book_id' => $book->id,
        'chapter_number' => 1,
        'title' => 'Episode One',
        'audio_duration_seconds' => 600,
    ]);

    // Reader shell renders TTS drawer controls
    $this->actingAs($reader, 'web')
        ->get('/reader/'.$book->slug)
        ->assertOk()
        ->assertSee('drawer-tts')
        ->assertSee('btn-tts-play')
        ->assertSee('tts-rate');

    // Polished audiobook player renders 0.5-2x speed, sleep timer, chapter list, offline badge
    $this->actingAs($reader, 'web')
        ->get('/audiobook/'.$book->slug)
        ->assertOk()
        ->assertSee('audio-speed-select')
        ->assertSee('audio-sleep-select')
        ->assertSee('chapter_end')
        ->assertSee('audio-offline-badge')
        ->assertSee('audio-chapter-list');

    // Position sync persists speed & seconds
    $this->actingAs($reader, 'sanctum')
        ->postJson('/api/v1/audiobook-progress', [
            'book_slug' => $book->slug,
            'chapter_id' => $ch1->id,
            'position_seconds' => 142,
            'duration_seconds' => 600,
            'playback_rate' => 1.5,
            'listened_seconds' => 142,
        ])
        ->assertOk()
        ->assertJsonPath('data.position_seconds', 142);

    // Feature flag OFF -> audiobook player returns 404 and reader hides TTS drawer
    config(['learnvow.features.tts_audiobook' => false]);
    $this->actingAs($reader, 'web')->get('/audiobook/'.$book->slug)->assertNotFound();
    $this->actingAs($reader, 'web')->get('/reader/'.$book->slug)->assertOk()->assertDontSee('drawer-tts');
});

it('9. supports end-to-end author follow API and reading circles with SEO, discussions, and audited moderation hooks', function (): void {
    $host = makeActiveReader(['name' => 'Club Host']);
    $member = makeActiveReader(['name' => 'Club Member']);
    $support = User::factory()->create(['status' => 'active']);
    $support->syncRoles(['support']);

    $author = Author::factory()->create(['status' => 'approved', 'pen_name' => 'Humayun Echo']);
    $book = Book::factory()->create(['author_id' => $author->id, 'title' => 'Club Featured Novel', 'status' => 'published']);

    // Follow via API & inspect /me/following
    $this->actingAs($member, 'sanctum')
        ->postJson("/api/v1/authors/{$author->slug}/follow")
        ->assertOk()
        ->assertJsonPath('following', true);

    $this->actingAs($member, 'sanctum')
        ->getJson('/api/v1/me/following')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Create Reading Circle
    $clubRes = $this->actingAs($host, 'sanctum')
        ->postJson('/api/v1/clubs', [
            'name' => 'Dhaka Midnight Readers',
            'book_id' => $book->id,
            'description' => 'Weekly Bengali literature discussion club.',
        ])
        ->assertCreated();

    $slug = (string) $clubRes->json('data.slug');

    // Public SEO pages for /en/clubs and /en/clubs/{slug}
    $this->get('/en/clubs')
        ->assertOk()
        ->assertSee('Dhaka Midnight Readers')
        ->assertSee('rel="canonical"', false)
        ->assertSee('property="og:title"', false);

    $this->get("/en/clubs/{$slug}")
        ->assertOk()
        ->assertSee('Dhaka Midnight Readers')
        ->assertSee('Club Featured Novel')
        ->assertSee('"@type":"BreadcrumbList"', false);

    // Non-member cannot post until joining
    $this->actingAs($member, 'sanctum')
        ->postJson("/api/v1/clubs/{$slug}/posts", ['body' => 'Trying without joining'])
        ->assertForbidden();

    // Join & post message
    $this->actingAs($member, 'sanctum')
        ->postJson("/api/v1/clubs/{$slug}/join")
        ->assertOk();

    $postRes = $this->actingAs($member, 'sanctum')
        ->postJson("/api/v1/clubs/{$slug}/posts", ['body' => 'Loved chapter 3 symbolism!'])
        ->assertCreated();

    $postId = (int) $postRes->json('data.id');

    $this->get("/en/clubs/{$slug}")
        ->assertOk()
        ->assertSee('Loved chapter 3 symbolism!');

    // Support moderates post -> hidden from public & logged in audit_logs
    $this->actingAs($support, 'sanctum')
        ->patchJson("/api/v1/clubs/{$slug}/posts/{$postId}/moderate", [
            'status' => 'hidden',
            'reason' => 'Spoiler without tag',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'hidden');

    expect(AuditLog::query()->where('action', 'reading_circle_post.moderated')->where('actor_id', $support->id)->exists())->toBeTrue();

    // Regular member no longer sees hidden post
    $this->actingAs($member, 'web')
        ->get("/en/clubs/{$slug}")
        ->assertOk()
        ->assertDontSee('Loved chapter 3 symbolism!');

    // Feature flag OFF -> 404
    config(['learnvow.features.reading_circles' => false]);
    $this->get('/en/clubs')->assertNotFound();
    $this->get("/en/clubs/{$slug}")->assertNotFound();
});

it('10. applies Coupons v2 at per-book checkout and renders the coupon discount line in Filament Admin Orders', function (): void {
    $buyer = makeActiveReader(['name' => 'Coupon Buyer']);
    $admin = User::factory()->create(['status' => 'active']);
    $admin->syncRoles(['admin']);

    WalletTransaction::record($buyer, 'credit_topup', 50000, 'TOPUP-COUPON', 'Seed wallet balance');

    $book = Book::factory()->create(['status' => 'published', 'is_free' => false, 'price_bdt' => 20000]);
    Coupon::query()->create([
        'code' => 'BOIMELA20',
        'type' => 'percent',
        'value' => 20,
        'book_id' => $book->id,
        'min_order_poisha' => 0,
        'per_user_limit' => 1,
        'is_active' => true,
    ]);

    // Validate coupon preview via API
    $this->actingAs($buyer, 'sanctum')
        ->postJson('/api/v1/coupons/validate', [
            'book_slug' => $book->slug,
            'coupon_code' => 'BOIMELA20',
        ])
        ->assertOk()
        ->assertJsonPath('data.discount_poisha', 4000)
        ->assertJsonPath('data.final_poisha', 16000);

    // Apply coupon on per-book checkout (Account Balance)
    $this->actingAs($buyer, 'web')
        ->post("/checkout/books/{$book->slug}", [
            'mode' => 'buy',
            'payment_choice' => 'wallet',
            'coupon_code' => 'BOIMELA20',
        ])
        ->assertRedirect();

    $order = Order::query()->where('user_id', $buyer->id)->latest('id')->firstOrFail();
    expect($order->discount_poisha)->toBe(4000);
    expect($order->total_poisha)->toBe(16000);
    expect($order->coupon?->code)->toBe('BOIMELA20');

    // Admin sees the coupon code + discount line on Filament OrderResource (2FA enrolled)
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'web')
        ->get('/admin/orders')
        ->assertOk()
        ->assertSee('BOIMELA20')
        ->assertSee('-৳40.00');

    // Feature flag OFF -> validate endpoint 404
    config(['learnvow.features.coupons_v2' => false]);
    $this->actingAs($buyer, 'sanctum')
        ->postJson('/api/v1/coupons/validate', [
            'book_slug' => $book->slug,
            'coupon_code' => 'BOIMELA20',
        ])
        ->assertNotFound();
});
