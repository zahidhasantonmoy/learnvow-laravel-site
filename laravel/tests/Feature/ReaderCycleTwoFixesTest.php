<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\Collection;
use App\Models\GiftCode;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\ReadingCircle;
use App\Models\ReadingCirclePost;
use App\Models\ReadingProgress;
use App\Models\Referral;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use App\Services\AuthService;
use App\Services\BillingService;
use App\Services\DeviceService;
use App\Services\EmailVerificationService;
use App\Services\ReadingCircleService;
use App\Services\ReaderService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function c2ReaderUser(array $overrides = []): User
{
    $user = User::factory()->create(array_merge(['status' => 'active'], $overrides));
    $user->syncRoles(['reader']);

    return $user;
}

it('C2-READER-001: sanitizes chapter HTML with DOMPurify and removes unsafe-eval from Reader CSP', function (): void {
    $readerJs = (string) file_get_contents(resource_path('js/reader.js'));
    expect($readerJs)
        ->toContain('DOMPurify.sanitize(chapter.content_html')
        ->not->toContain('this.fallbackEl.innerHTML = chapter.content_html');

    $book = Book::factory()->create(['status' => 'published', 'is_free' => true]);
    $res = $this->get("/reader/{$book->slug}")->assertOk();
    $csp = (string) $res->headers->get('Content-Security-Policy');
    expect($csp)->not->toContain('unsafe-eval');
});

it('C2-READER-002: enforces 3-device limit on paid PDF metadata and streaming endpoints', function (): void {
    Storage::fake('r2');

    $reader = c2ReaderUser(['plan' => 'pay_per_book']);
    $author = Author::factory()->create(['status' => 'approved']);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
        'is_free' => false,
        'is_public_domain' => false,
        'price_bdt' => 15000,
    ]);
    BookFile::query()->create([
        'book_id' => $book->id,
        'type' => 'pdf',
        'disk' => 'r2',
        'storage_path' => 'books/private/paid.pdf',
        'original_filename' => 'paid.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 128,
        'is_active' => true,
    ]);
    Storage::disk('r2')->put('books/private/paid.pdf', '%PDF-1.4 test bytes');

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    $devices = app(DeviceService::class);
    $devices->registerOrTouch($reader, 'dev-1', 'Phone 1', 'android');
    $devices->registerOrTouch($reader, 'dev-2', 'Phone 2', 'android');
    $devices->registerOrTouch($reader, 'dev-3', 'Laptop', 'web');

    Sanctum::actingAs($reader);

    // 4th device is blocked on pdfMeta
    $this->withHeader('X-Device-Id', 'dev-4')
        ->getJson("/api/v1/books/{$book->slug}/pdf")
        ->assertForbidden()
        ->assertJsonPath('error', 'device_limit_exceeded');

    // 4th device is blocked on streamPdf even with a valid signed URL
    $signed = URL::temporarySignedRoute('api.v1.books.pdf.stream', now()->addMinutes(10), [
        'slug' => $book->slug,
        'uid' => $reader->id,
    ]);
    $this->withHeader('X-Device-Id', 'dev-4')
        ->get($signed)
        ->assertForbidden()
        ->assertJsonPath('error', 'device_limit_exceeded');

    // Registered device succeeds
    $this->withHeader('X-Device-Id', 'dev-1')
        ->getJson("/api/v1/books/{$book->slug}/pdf")
        ->assertOk();
});

it('C2-READER-003: prevents PII leaks in clubs/moderate, gifts/redeem, and referrals JSON', function (): void {
    $owner = c2ReaderUser(['name' => 'Owner', 'email' => 'owner.pii@example.com', 'phone' => '+8801700111222']);
    $sender = c2ReaderUser(['name' => 'Gift Sender', 'email' => 'sender.pii@example.com', 'phone' => '+8801800111222']);
    $recipient = c2ReaderUser(['name' => 'Gift Recipient']);
    $referee = c2ReaderUser(['name' => 'Referee', 'phone' => '+8801900111222']);
    $book = Book::factory()->create(['status' => 'published', 'is_free' => false, 'price_bdt' => 15000]);

    // 1. clubs/moderate strips user/moderator email & phone
    $circle = app(ReadingCircleService::class)->createCircle($owner, 'Safe Club');
    $post = app(ReadingCircleService::class)->postMessage($circle, $owner, 'Hello readers');
    Sanctum::actingAs($owner);
    $modRes = $this->patchJson("/api/v1/clubs/{$circle->slug}/posts/{$post->id}/moderate", [
        'status' => 'hidden',
        'reason' => 'Spam',
    ])->assertOk();
    expect($modRes->getContent())->not->toContain('owner.pii@example.com')->not->toContain('+8801700111222');

    // 2. gifts/redeem strips sender email & phone
    $order = Order::query()->create([
        'order_number' => 'LV-GIFT-PII-1', 'user_id' => $sender->id, 'type' => 'gift',
        'subtotal_poisha' => 15000, 'discount_poisha' => 0, 'fee_poisha' => 0, 'total_poisha' => 15000,
        'currency' => 'BDT', 'status' => 'paid',
    ]);
    $gift = GiftCode::query()->create([
        'order_id' => $order->id, 'book_id' => $book->id, 'sender_user_id' => $sender->id,
        'recipient_contact' => '01999888777', 'code' => 'LVGIFT-PII-0001', 'status' => 'active',
    ]);
    Sanctum::actingAs($recipient);
    $giftRes = $this->postJson('/api/v1/gifts/redeem', ['code' => $gift->code])->assertOk();
    expect($giftRes->getContent())->not->toContain('sender.pii@example.com')->not->toContain('+8801800111222');

    // 3. referrals omits referee_phone & device_id
    Referral::query()->create([
        'referrer_id' => $owner->id, 'referee_id' => $referee->id, 'referral_code' => 'REF-PII-1',
        'reward_days' => 7, 'referee_phone' => '+8801900111222', 'device_id' => 'secret-dev-fp',
        'status' => 'rewarded', 'rewarded_at' => now(),
    ]);
    Sanctum::actingAs($owner);
    $refRes = $this->getJson('/api/v1/referrals')->assertOk();
    expect($refRes->getContent())->not->toContain('+8801900111222')->not->toContain('secret-dev-fp');
});

it('C2-READER-004: holds email signup referral reward as pending until email is verified', function (): void {
    $referrer = c2ReaderUser(['phone' => '+8801711000999']);
    $code = $referrer->ensureReferralCode();

    $result = app(AuthService::class)->registerWithEmail(
        name: 'New Email Reader',
        email: 'newref@example.com',
        password: 'StrongPassword123!',
        rawPhone: null,
        deviceId: 'ref-dev-1',
        referralCode: $code,
    );
    $referee = $result['user'];

    $referral = Referral::query()->where('referee_id', $referee->id)->firstOrFail();
    expect($referral->status)->toBe('pending')
        ->and($referrer->fresh()->canUsePremium())->toBeFalse()
        ->and($referee->fresh()->canUsePremium())->toBeFalse();

    // Verify email -> pending referral now awards 7 days Premium to both users
    $emailCode = app(EmailVerificationService::class)->sendWelcomeAndVerification($referee);
    expect(app(EmailVerificationService::class)->verifyCode($referee->fresh(), (string) $emailCode))->toBeTrue();

    expect($referral->fresh()->status)->toBe('rewarded')
        ->and($referrer->fresh()->canUsePremium())->toBeTrue()
        ->and($referee->fresh()->canUsePremium())->toBeTrue();
});

it('C2-READER-005 & C2-READER-006: uses dedicated email-otp limiters, locks after 5 wrong email codes, and prevents OTP cross-purpose replay', function (): void {
    expect(Route::getRoutes()->getByName('verification.code')?->gatherMiddleware())->toContain('throttle:email-otp-verify')
        ->and(Route::getRoutes()->getByName('verification.send')?->gatherMiddleware())->toContain('throttle:email-otp')
        ->and(Route::getRoutes()->getByName('api.v1.email.verify_code')?->gatherMiddleware())->toContain('throttle:email-otp-verify');

    $user = c2ReaderUser(['email' => 'locktest@example.com', 'email_verified_at' => null]);
    $emailSvc = app(EmailVerificationService::class);
    $realCode = $emailSvc->sendWelcomeAndVerification($user);

    for ($i = 0; $i < 5; $i++) {
        expect($emailSvc->verifyCode($user->fresh(), '000000'))->toBeFalse();
    }
    // Even the real code now fails because hash was cleared on lockout
    expect($emailSvc->verifyCode($user->fresh(), (string) $realCode))->toBeFalse();

    // Cross-purpose OTP replay: phone_verify OTP MUST NOT work for login auth
    OtpCode::query()->create([
        'phone' => '+8801712345678',
        'code_hash' => Hash::make('123456'),
        'purpose' => 'phone_verify',
        'expires_at' => now()->addMinutes(5),
    ]);
    expect(fn () => app(AuthService::class)->verifyOtp('+8801712345678', '123456', 'dev-x'))
        ->toThrow(ValidationException::class);
});

it('C2-READER-007: revokes Sanctum tokens on web password reset', function (): void {
    $user = c2ReaderUser(['email' => 'reset@example.com']);
    $user->createToken('mobile-app');
    expect($user->tokens()->count())->toBe(1);

    $token = Password::createToken($user);
    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'BrandNewPass123!',
        'password_confirmation' => 'BrandNewPass123!',
    ])->assertRedirect(route('login'));

    expect($user->tokens()->count())->toBe(0);
});

it('C2-READER-008/009/010: renders real Continue Reading progress, localized /bn/collections, blocks unpublished books, and allows sample ch.1', function (): void {
    $reader = c2ReaderUser();
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 20000,
        'sample_percent' => 20,
    ]);
    $draftBook = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'draft',
    ]);
    $ch1 = BookChapter::query()->create([
        'book_id' => $book->id, 'chapter_number' => 1, 'title' => 'Ch 1', 'slug' => 'ch-1',
        'content_html' => '<p>Sample opening</p>', 'is_sample' => true,
    ]);
    BookChapter::query()->create([
        'book_id' => $book->id, 'chapter_number' => 2, 'title' => 'Ch 2', 'slug' => 'ch-2',
        'content_html' => '<p>Paid content</p>', 'is_sample' => false,
    ]);

    ReadingProgress::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'chapter' => 3,
        'percent' => 42.5,
        'last_read_at' => now(),
    ]);

    // Continue Reading shows real percent & chapter (not 0% · Ch. 1)
    $this->actingAs($reader, 'web')
        ->get('/en')
        ->assertOk()
        ->assertSee('43% · Ch. 3');

    // /bn/collections returns 200 and blocks adding unpublished draft books
    $collection = Collection::query()->create([
        'user_id' => $reader->id,
        'name' => 'Favorites',
        'slug' => 'favorites-c2',
    ]);
    $this->actingAs($reader, 'web')
        ->get('/bn/collections')
        ->assertOk()
        ->assertSee('একটি বই বেছে নিন');

    $this->actingAs($reader, 'web')
        ->post("/collections/{$collection->id}/books", ['book_id' => $draftBook->id])
        ->assertNotFound();

    // Logged-in unentitled reader can read sample chapter 1 without ?mode=sample
    $stream = app(ReaderService::class)->streamChapter($reader, $book, $ch1, requestedSampleMode: false);
    expect($stream['chapter']['mode'])->toBe('sample');
});

it('C2-READER-012/013: serves web password change & notification prefs and preserves pay_per_book on subscription downgrade', function (): void {
    $reader = c2ReaderUser(['password' => Hash::make('OldPass123!'), 'plan' => 'premium']);
    $book = Book::factory()->create(['status' => 'published', 'is_free' => false, 'price_bdt' => 15000]);
    UserBook::query()->create([
        'user_id' => $reader->id, 'book_id' => $book->id, 'source' => 'owned', 'granted_at' => now(),
    ]);

    $this->actingAs($reader, 'web')
        ->get('/account/profile')
        ->assertOk()
        ->assertSee('Change Password')
        ->assertSee('Notification Preferences');

    $this->actingAs($reader, 'web')
        ->put('/account/notifications', ['email_orders' => '1', 'in_app_alerts' => '1'])
        ->assertRedirect();
    expect($reader->fresh()->notification_preferences['email_orders'])->toBeTrue()
        ->and($reader->fresh()->notification_preferences['email_new_books'])->toBeFalse();

    $reader->createToken('old-token');
    $this->actingAs($reader, 'web')
        ->put('/account/password', [
            'current_password' => 'OldPass123!',
            'password' => 'NewPass1234!',
            'password_confirmation' => 'NewPass1234!',
        ])
        ->assertRedirect();
    expect(Hash::check('NewPass1234!', $reader->fresh()->password))->toBeTrue()
        ->and($reader->tokens()->count())->toBe(0);

    // Subscription expiry downgrade keeps pay_per_book for owners of purchased books!
    $plan = SubscriptionPlan::query()->firstOrCreate(
        ['slug' => 'learnvow-premium'],
        ['name' => 'LearnVow Premium', 'price_poisha' => 9900, 'billing_interval' => 'month', 'billing_interval_count' => 1, 'trial_days' => 7, 'is_active' => true]
    );
    Subscription::query()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'grace',
        'starts_at' => now()->subMonth(),
        'ends_at' => now()->subDays(4),
        'grace_ends_at' => now()->subHour(),
    ]);
    app(BillingService::class)->processDailySubscriptionLifecycle();
    expect($reader->fresh()->plan)->toBe('pay_per_book');
});
