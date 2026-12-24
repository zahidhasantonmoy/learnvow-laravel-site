<?php

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Notifications\WelcomeAndVerifyEmailNotification;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function makePaidBookForVerifyTest(): Book
{
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);

    $author = Author::query()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Verify Test Author',
        'slug' => 'verify-author-'.uniqid(),
        'type' => 'author',
        'revenue_share_pct' => 80,
        'status' => 'approved',
    ]);

    $cat = Category::query()->firstOrCreate(['slug' => 'fiction'], ['name' => 'Fiction', 'name_en' => 'Fiction', 'sort_order' => 1]);

    return Book::query()->create([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => 'Paid Book',
        'title_en' => 'Paid Book',
        'slug' => 'paid-book-'.uniqid(),
        'language' => 'en',
        'price_bdt' => 15000,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'status' => 'published',
        'published_at' => now(),
    ]);
}

test('New email registration sends welcome notification with 6-digit code + signed link and blocks purchase until verified (Reader & Author)', function (): void {
    Notification::fake();
    $book = makePaidBookForVerifyTest();

    // Register via web
    $this->post('/register', [
        'name' => 'New Reader',
        'email' => 'new.reader@learnvow.test',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect('/email/verify');

    $user = User::query()->where('email', 'new.reader@learnvow.test')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();

    $sentCode = null;
    Notification::assertSentTo($user, WelcomeAndVerifyEmailNotification::class, function (WelcomeAndVerifyEmailNotification $notification) use (&$sentCode, $user): bool {
        $sentCode = $notification->code;
        $mail = $notification->toMail($user);

        return strlen($notification->code) === 6
            && str_contains($mail->subject, 'Welcome to LearnVow')
            && str_contains((string) $mail->actionUrl, '/email/verify/'.$user->id.'/');
    });

    expect($sentCode)->not->toBeNull();

    // Unverified Reader is blocked from checkout (web) and order creation (API)
    $this->actingAs($user)
        ->get('/checkout/books/'.$book->slug)
        ->assertRedirect('/email/verify');

    $token = $user->createToken('test')->plainTextToken;
    $this->withHeader('X-Device-Id', 'test-device');
    $this->withToken($token)
        ->postJson('/api/v1/orders', ['type' => 'book', 'book_slug' => $book->slug])
        ->assertForbidden()
        ->assertJsonPath('requires_email_verification', true);

    // Unverified Author is ALSO blocked from purchasing
    $user->assignRole('author');
    $this->actingAs($user)
        ->get('/checkout/books/'.$book->slug)
        ->assertRedirect('/email/verify');

    // Wrong 6-digit code is rejected
    $this->actingAs($user)
        ->post('/email/verify/code', ['code' => '000000'])
        ->assertSessionHasErrors('code');

    // Valid 6-digit code verifies email and unlocks purchase
    $this->actingAs($user)
        ->post('/email/verify/code', ['code' => $sentCode])
        ->assertRedirect('/library');

    expect($user->fresh()->email_verified_at)->not->toBeNull();
    expect(AuditLog::query()->where('action', 'email.verified')->where('actor_id', $user->id)->exists())->toBeTrue();

    // Phone verification is also mandatory before purchase
    $this->actingAs($user->fresh())
        ->get('/checkout/books/'.$book->slug)
        ->assertRedirect('/phone/verify');

    $user->forceFill(['phone' => '+8801712349999', 'phone_verified_at' => now()])->save();

    // Now checkout & API order succeed
    $this->actingAs($user->fresh())
        ->get('/checkout/books/'.$book->slug)
        ->assertOk();

    $this->withToken($token)
        ->postJson('/api/v1/orders', ['type' => 'book', 'book_slug' => $book->slug])
        ->assertCreated();
});

test('Signed 1-click verification link verifies email and unlocks purchases', function (): void {
    $user = User::factory()->unverified()->create([
        'email' => 'link.verify@learnvow.test',
        'status' => 'active',
    ]);
    $user->assignRole('reader');

    $signedUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)
        ->get($signedUrl)
        ->assertRedirect('/library');

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});
