<?php

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Collection as BookCollection;
use App\Models\Device;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReadingProgress;
use App\Models\Report;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserBook;
use App\Models\VocabularyEntry;
use App\Services\AdminOperationsService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function fapitReader(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'plan' => 'free',
        'country' => 'BD',
    ], $overrides));
    $user->assignRole('reader');

    return $user;
}

function fapitBook(array $overrides = []): Book
{
    $author = Author::factory()->create(['status' => 'approved']);
    $slug = 'fapit-book-'.uniqid();

    $book = Book::factory()->create(array_merge([
        'author_id' => $author->id,
        'title' => 'Flutter Book '.$slug,
        'title_en' => 'Flutter Book',
        'slug' => $slug,
        'price_bdt' => 15000,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => false,
        'book_type' => 'ebook',
        'has_audiobook' => false,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'sample_percent' => 20,
    ], $overrides));

    BookChapter::factory()->create([
        'book_id' => $book->id,
        'chapter_number' => 1,
        'slug' => 'chapter-1',
        'title' => 'Chapter 1',
        'is_sample' => true,
    ]);

    return $book->fresh();
}

function fapitRelativeUrl(string $url): string
{
    $parts = parse_url($url);

    return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
}

it('enriches /health with version gate, maintenance, features, and server time', function (): void {
    $response = $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('version', 'v1')
        ->assertJsonStructure([
            'status',
            'app',
            'version',
            'min_android_version',
            'latest_android_version',
            'update_url',
            'maintenance_mode',
            'maintenance_message_en',
            'maintenance_message_bn',
            'features',
            'server_time',
        ]);

    expect($response->json('min_android_version'))->toBe('1.0.0')
        ->and($response->json('maintenance_mode'))->toBeFalse()
        ->and($response->json('features'))->toBeArray()
        ->and($response->json('server_time'))->not->toBeEmpty();

    config()->set('learnvow.android.min_android_version', '2.1.0');
    config()->set('learnvow.android.latest_android_version', '2.3.0');
    config()->set('learnvow.android.update_url', 'https://example.test/app');
    config()->set('learnvow.android.maintenance_mode', true);
    config()->set('learnvow.android.maintenance_message_en', 'Down for maintenance EN');
    config()->set('learnvow.android.maintenance_message_bn', 'রক্ষণাবেক্ষণ BN');

    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonPath('min_android_version', '2.1.0')
        ->assertJsonPath('latest_android_version', '2.3.0')
        ->assertJsonPath('update_url', 'https://example.test/app')
        ->assertJsonPath('maintenance_mode', true)
        ->assertJsonPath('maintenance_message_en', 'Down for maintenance EN')
        ->assertJsonPath('maintenance_message_bn', 'রক্ষণাবেক্ষণ BN');
});

it('issues a signed one-time 60 second reader session handoff and supports embed mode', function (): void {
    $reader = fapitReader();
    $book = fapitBook(['is_free' => true, 'price_bdt' => 0]);

    $this->postJson('/api/v1/reader-session', ['book_slug' => $book->slug])
        ->assertUnauthorized();

    Sanctum::actingAs($reader);

    $this->postJson('/api/v1/reader-session', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('book_slug');

    $response = $this->postJson('/api/v1/reader-session', [
        'book_slug' => $book->slug,
        'chapter' => 1,
        'cfi' => 'epubcfi(/6/4!/4/2/2)',
    ])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonStructure(['url', 'expires_at']);

    $signedUrl = (string) $response->json('url');
    $relative = fapitRelativeUrl($signedUrl);

    expect($signedUrl)->toContain('/reader/session/')
        ->and($signedUrl)->toContain('signature=')
        ->and((string) $response->json('expires_at'))->not->toBeEmpty();

    $this->get($relative)->assertRedirect();
    // Token was already consumed above; a second request must fail with 410.
    $this->get($relative)->assertStatus(410);

    auth('web')->logout();

    $freshResponse = $this->postJson('/api/v1/reader-session', [
        'book_slug' => $book->slug,
        'chapter' => 1,
        'cfi' => 'epubcfi(/6/4!/4/2/2)',
    ])->assertOk();

    $redirect = $this->get(fapitRelativeUrl((string) $freshResponse->json('url')))->assertRedirect();
    $location = (string) $redirect->headers->get('Location');
    expect($location)
        ->toContain('/reader/'.$book->slug)
        ->toContain('embed=1')
        ->toContain('chapter=1')
        ->toContain('cfi=');

    $this->assertAuthenticatedAs($reader, 'web');

    // The consumed URL cannot be replayed, and a tampered signature is rejected.
    $this->get(fapitRelativeUrl((string) $freshResponse->json('url')))->assertStatus(410);
    $this->get(fapitRelativeUrl((string) $freshResponse->json('url')).'&tamper=1')->assertStatus(403);

    // Signed URL expiry beyond 60 seconds is rejected.
    $expiredResponse = $this->postJson('/api/v1/reader-session', ['book_slug' => $book->slug])->assertOk();
    $expiredRelative = fapitRelativeUrl((string) $expiredResponse->json('url'));
    $this->travel(61)->seconds();
    $this->get($expiredRelative)->assertStatus(403);
    $this->travelBack();

    // Embed mode hides public/upsell chrome while keeping the reader runtime config.
    $this->actingAs($reader)
        ->get('/reader/'.$book->slug.'?embed=1')
        ->assertOk()
        ->assertSee('data-embed="true"', false)
        ->assertSee('#reader-locked-panel, #reader-signin-prompt { display: none !important; }', false)
        ->assertSee('learnvow-reader-config', false);

    $this->actingAs($reader)
        ->get('/reader/'.$book->slug)
        ->assertOk()
        ->assertSee('data-embed="false"', false);
});

it('enforces X-Device-Id for Bearer requests and prefers it over body device_id on login', function (): void {
    $reader = fapitReader();
    $token = $reader->createToken('device:device-a')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/me')
        ->assertStatus(422)
        ->assertJsonPath('error', 'device_id_required');

    $this->withToken($token)
        ->withHeader('X-Device-Id', str_repeat('a', 129))
        ->getJson('/api/v1/me')
        ->assertStatus(422)
        ->assertJsonPath('error', 'device_id_invalid');

    $this->withToken($token)
        ->withHeader('X-Device-Id', 'device-b')
        ->getJson('/api/v1/me')
        ->assertForbidden()
        ->assertJsonPath('error', 'device_mismatch');

    $this->withToken($token)
        ->withHeader('X-Device-Id', 'device-a')
        ->getJson('/api/v1/me')
        ->assertOk();

    // Session-auth requests still work without the header.
    Sanctum::actingAs($reader);
    $this->getJson('/api/v1/me')->assertOk();

    // Login prefers the header over body device_id.
    $loginUser = fapitReader([
        'email' => 'fapit-login@example.test',
        'password' => Hash::make('Secret123!'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $loginUser->email,
        'password' => 'Secret123!',
        'device_id' => 'body-device',
    ], ['X-Device-Id' => 'header-device'])
        ->assertOk()
        ->assertJsonStructure(['token', 'user']);

    expect(Device::query()->where('user_id', $loginUser->id)->where('device_id', 'header-device')->exists())->toBeTrue()
        ->and(Device::query()->where('user_id', $loginUser->id)->where('device_id', 'body-device')->exists())->toBeFalse();
});

it('enriches /me with verification flags, country, and premium end timestamp', function (): void {
    $reader = User::factory()->unverified()->create([
        'status' => 'active',
        'email_verified_at' => null,
        'phone_verified_at' => null,
        'country' => 'BD',
    ]);
    $reader->assignRole('reader');

    Sanctum::actingAs($reader);
    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('email_verified', false)
        ->assertJsonPath('phone_verified', false)
        ->assertJsonPath('email_verified_at', null)
        ->assertJsonPath('phone_verified_at', null)
        ->assertJsonPath('premium_ends_at', null)
        ->assertJsonPath('country', 'BD');

    $verifiedAt = now()->subDay()->startOfSecond();
    $reader->forceFill([
        'email_verified_at' => $verifiedAt,
        'phone_verified_at' => $verifiedAt,
    ])->save();

    $plan = SubscriptionPlan::factory()->create();
    $endsAt = now()->addDays(15)->startOfSecond();
    Subscription::factory()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDays(15),
        'ends_at' => $endsAt,
    ]);

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('email_verified', true)
        ->assertJsonPath('phone_verified', true)
        ->assertJsonPath('email_verified_at', $verifiedAt->toIso8601String())
        ->assertJsonPath('phone_verified_at', $verifiedAt->toIso8601String())
        ->assertJsonPath('premium_ends_at', $endsAt->toIso8601String());
});

it('deletes and anonymizes an account via DELETE /me and blocks Super Admin self-deletion', function (): void {
    $reader = fapitReader(['name' => 'Delete Me', 'email' => 'delete.me@example.test']);
    $oldEmail = $reader->email;
    $oldPhone = $reader->phone;
    $device = Device::factory()->create([
        'user_id' => $reader->id,
        'device_id' => 'del-device',
        'fcm_token' => 'fcm-token',
        'fcm_token_updated_at' => now(),
    ]);
    $current = $reader->createToken('device:del-device');
    $reader->createToken('other-device');

    $this->withToken($current->plainTextToken)
        ->withHeader('X-Device-Id', 'del-device')
        ->deleteJson('/api/v1/me', ['confirm_delete' => 'WRONG'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('confirm_delete');

    $this->withToken($current->plainTextToken)
        ->withHeader('X-Device-Id', 'del-device')
        ->deleteJson('/api/v1/me', ['confirm_delete' => 'DELETE'])
        ->assertOk()
        ->assertJsonPath('deleted', true);

    $reader->refresh();
    expect($reader->status)->toBe('banned')
        ->and($reader->email)->toBeNull()
        ->and($reader->phone)->toBeNull()
        ->and($reader->name)->toBe('Deleted User #'.$reader->id)
        ->and($reader->tokens()->count())->toBe(0)
        ->and($device->fresh()->revoked_at)->not->toBeNull()
        ->and($device->fresh()->fcm_token)->toBeNull()
        ->and(AuditLog::query()->where('action', 'account.self_deleted')->where('subject_id', $reader->id)->exists())->toBeTrue();

    expect($oldEmail)->not->toBeNull()->and($oldPhone)->not->toBeNull();

    $superAdmin = User::query()->role('super-admin')->firstOrFail();
    $superToken = $superAdmin->createToken('device:super-device')->plainTextToken;

    $this->withToken($superToken)
        ->withHeader('X-Device-Id', 'super-device')
        ->deleteJson('/api/v1/me', ['confirm_delete' => 'DELETE'])
        ->assertForbidden();
});

it('changes password with current password validation and keeps the current token', function (): void {
    $reader = fapitReader([
        'email' => 'password.change@example.test',
        'password' => Hash::make('OldPassword1!'),
    ]);
    $currentToken = $reader->createToken('device:pw-device');
    $otherToken = $reader->createToken('device:other-device');

    $this->withToken($currentToken->plainTextToken)
        ->withHeader('X-Device-Id', 'pw-device')
        ->putJson('/api/v1/me/password', [
            'current_password' => 'WrongPassword1!',
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('current_password');

    $this->withToken($currentToken->plainTextToken)
        ->withHeader('X-Device-Id', 'pw-device')
        ->putJson('/api/v1/me/password', [
            'current_password' => 'OldPassword1!',
            'password' => 'NewPassword1!',
            'password_confirmation' => 'NewPassword1!',
        ])
        ->assertOk();

    expect(Hash::check('NewPassword1!', $reader->fresh()->password))->toBeTrue()
        ->and($reader->tokens()->whereKey($currentToken->accessToken->id)->exists())->toBeTrue()
        ->and($reader->tokens()->whereKey($otherToken->accessToken->id)->exists())->toBeFalse();

    $this->withToken($currentToken->plainTextToken)
        ->withHeader('X-Device-Id', 'pw-device')
        ->getJson('/api/v1/me')
        ->assertOk();
});

it('sends generic forgot-password responses and resets password with token validation', function (): void {
    Notification::fake();

    $reader = fapitReader([
        'email' => 'forgot.pass@example.test',
        'password' => Hash::make('OldPassword1!'),
    ]);
    $reader->createToken('device:reset-device');

    $this->postJson('/api/v1/auth/forgot-password', ['email' => $reader->email])
        ->assertOk()
        ->assertJsonPath('message', 'If an account with that email exists, a password reset link has been sent.');

    Notification::assertSentTo($reader, ResetPassword::class);

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'missing@example.test'])
        ->assertOk()
        ->assertJsonPath('message', 'If an account with that email exists, a password reset link has been sent.');

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'not-an-email'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $token = Password::broker()->createToken($reader);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $reader->email,
        'token' => 'invalid-token',
        'password' => 'NewPassword1!',
        'password_confirmation' => 'NewPassword1!',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $reader->email,
        'token' => $token,
        'password' => 'NewPassword1!',
        'password_confirmation' => 'NewPassword1!',
    ])->assertOk();

    expect(Hash::check('NewPassword1!', $reader->fresh()->password))->toBeTrue()
        ->and($reader->tokens()->count())->toBe(0);
});

it('stores and clears FCM tokens for the current device', function (): void {
    $reader = fapitReader();
    $device = Device::factory()->create([
        'user_id' => $reader->id,
        'device_id' => 'fcm-device',
    ]);
    $token = $reader->createToken('device:fcm-device')->plainTextToken;

    $this->withToken($token)
        ->withHeader('X-Device-Id', 'fcm-device')
        ->postJson('/api/v1/me/devices/fcm-token', ['token' => 'fcm-token-123'])
        ->assertOk()
        ->assertJsonPath('updated', true)
        ->assertJsonPath('device_id', 'fcm-device');

    expect($device->fresh()->fcm_token)->toBe('fcm-token-123')
        ->and($device->fresh()->fcm_token_updated_at)->not->toBeNull();

    $this->withToken($token)
        ->withHeader('X-Device-Id', 'fcm-device')
        ->postJson('/api/v1/me/devices/fcm-token', ['token' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('token');

    $unknownToken = $reader->createToken('device:unknown-device')->plainTextToken;
    $this->flushHeaders()
        ->withToken($unknownToken)
        ->withHeader('X-Device-Id', 'unknown-device')
        ->postJson('/api/v1/me/devices/fcm-token', ['token' => 'fcm-token-123'])
        ->assertNotFound();

    $this->withToken($token)
        ->withHeader('X-Device-Id', 'fcm-device')
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    expect($device->fresh()->fcm_token)->toBeNull()
        ->and($device->fresh()->fcm_token_updated_at)->toBeNull();
});

it('paginates /me/library with tabs and enriched book metadata', function (): void {
    $reader = fapitReader();

    $ownedBook = fapitBook(['is_free' => false, 'book_type' => 'both', 'has_audiobook' => true]);
    $giftBook = fapitBook(['is_free' => false]);
    $subscriptionBook = fapitBook(['is_subscription_included' => true]);
    $premiumFlagOwnedBook = fapitBook(['is_subscription_included' => true]);
    $freeBook = fapitBook(['is_free' => true, 'is_public_domain' => true, 'price_bdt' => 0]);
    $completedBook = fapitBook(['is_free' => false]);
    $deletedBook = fapitBook(['is_free' => false]);

    $rows = [
        [$ownedBook, 'owned'],
        [$giftBook, 'gift'],
        [$subscriptionBook, 'subscription'],
        [$premiumFlagOwnedBook, 'owned'],
        [$freeBook, 'free'],
        [$completedBook, 'owned'],
        [$deletedBook, 'owned'],
    ];

    foreach ($rows as [$book, $source]) {
        UserBook::query()->create([
            'user_id' => $reader->id,
            'book_id' => $book->id,
            'source' => $source,
            'granted_at' => now()->subMinutes($book->id),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    ReadingProgress::query()->create([
        'user_id' => $reader->id,
        'book_id' => $ownedBook->id,
        'chapter' => 'Chapter 1',
        'percent' => 45,
        'last_read_at' => now(),
    ]);
    ReadingProgress::query()->create([
        'user_id' => $reader->id,
        'book_id' => $completedBook->id,
        'chapter' => 'Chapter 1',
        'percent' => 100,
        'last_read_at' => now(),
    ]);

    $deletedBook->delete();

    Sanctum::actingAs($reader);

    $all = $this->getJson('/api/v1/me/library?per_page=2')
        ->assertOk()
        ->assertJsonStructure([
            'data',
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'from', 'last_page', 'path', 'per_page', 'to', 'total'],
        ])
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.total', 6);

    expect(count($all->json('data')))->toBe(2);

    $items = collect($this->getJson('/api/v1/me/library?per_page=48')->assertOk()->json('data'))->keyBy('slug');

    expect($items)->toHaveKey($ownedBook->slug)
        ->and($items)->not->toHaveKey($deletedBook->slug)
        ->and($items[$ownedBook->slug]['book_type'])->toBe('both')
        ->and($items[$ownedBook->slug]['has_audiobook'])->toBeTrue()
        ->and($items[$ownedBook->slug]['progress_percent'])->toEqual(45)
        ->and($items[$ownedBook->slug]['completed'])->toBeFalse()
        ->and($items[$ownedBook->slug]['covers'])->toBeArray()
        ->and($items[$freeBook->slug]['is_free'])->toBeTrue()
        ->and($items[$completedBook->slug]['completed'])->toBeTrue();

    $ownedSlugs = collect($this->getJson('/api/v1/me/library?tab=owned&per_page=48')->assertOk()->json('data'))->pluck('slug')->all();
    expect($ownedSlugs)->toContain($ownedBook->slug, $giftBook->slug, $completedBook->slug)
        ->not->toContain($subscriptionBook->slug, $freeBook->slug);

    $premiumSlugs = collect($this->getJson('/api/v1/me/library?tab=premium&per_page=48')->assertOk()->json('data'))->pluck('slug')->all();
    expect($premiumSlugs)->toContain($subscriptionBook->slug, $premiumFlagOwnedBook->slug)
        ->not->toContain($ownedBook->slug, $freeBook->slug);

    $freeSlugs = collect($this->getJson('/api/v1/me/library?tab=free&per_page=48')->assertOk()->json('data'))->pluck('slug')->all();
    expect($freeSlugs)->toBe([$freeBook->slug]);

    $completedSlugs = collect($this->getJson('/api/v1/me/library?tab=completed&per_page=48')->assertOk()->json('data'))->pluck('slug')->all();
    expect($completedSlugs)->toBe([$completedBook->slug]);

    $this->getJson('/api/v1/me/library?tab=invalid')->assertStatus(422)->assertJsonValidationErrors('tab');
});

it('shows a single order only to its owner or an admin', function (): void {
    $owner = fapitReader();
    $other = fapitReader();
    $book = fapitBook();

    $order = Order::factory()->create(['user_id' => $owner->id]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'title_snapshot' => $book->title,
    ]);

    Sanctum::actingAs($owner);
    $this->getJson('/api/v1/orders/'.$order->id)
        ->assertOk()
        ->assertJsonPath('data.id', $order->id)
        ->assertJsonPath('data.items.0.book.id', $book->id)
        ->assertJsonStructure(['data' => ['id', 'items', 'payments', 'gift_code']]);

    Sanctum::actingAs($other);
    $this->getJson('/api/v1/orders/'.$order->id)->assertForbidden();

    $admin = fapitReader();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/orders/'.$order->id)->assertOk();
});

it('supports HTTP Range streaming for audiobooks with 206 and 416 responses', function (): void {
    Storage::fake('r2');
    $content = 'ABCDEFGHIJ';
    Storage::disk('r2')->put('audio/range-ch1.mp3', $content);

    $reader = fapitReader();
    $book = fapitBook(['is_free' => true, 'price_bdt' => 0, 'has_audiobook' => true, 'book_type' => 'audiobook']);

    $chapter = BookChapter::factory()->create([
        'book_id' => $book->id,
        'chapter_number' => 2,
        'slug' => 'audio-chapter',
        'audio_disk' => 'r2',
        'audio_path' => 'audio/range-ch1.mp3',
        'audio_duration_seconds' => 120,
    ]);

    $url = URL::temporarySignedRoute(
        'api.v1.audiobook.stream',
        now()->addMinutes(10),
        ['slug' => $book->slug, 'chapter' => $chapter->id, 'uid' => $reader->id]
    );

    Sanctum::actingAs($reader);

    $full = $this->get($url)
        ->assertOk()
        ->assertHeader('Accept-Ranges', 'bytes')
        ->assertHeader('Content-Type', 'audio/mpeg');
    expect($full->streamedContent())->toBe($content);

    $first = $this->withHeader('Range', 'bytes=0-3')->get($url);
    $first->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 0-3/10')
        ->assertHeader('Content-Length', '4');
    expect($first->streamedContent())->toBe('ABCD');

    $open = $this->withHeader('Range', 'bytes=4-')->get($url);
    $open->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 4-9/10')
        ->assertHeader('Content-Length', '6');
    expect($open->streamedContent())->toBe('EFGHIJ');

    $suffix = $this->withHeader('Range', 'bytes=-3')->get($url);
    $suffix->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 7-9/10')
        ->assertHeader('Content-Length', '3');
    expect($suffix->streamedContent())->toBe('HIJ');

    $this->withHeader('Range', 'bytes=50-')->get($url)
        ->assertStatus(416)
        ->assertHeader('Content-Range', 'bytes */10');

    $this->withHeader('Range', 'bytes=abc')->get($url)
        ->assertStatus(416)
        ->assertHeader('Content-Range', 'bytes */10');

    $this->withHeader('Range', 'bytes=5-2')->get($url)
        ->assertStatus(416)
        ->assertHeader('Content-Range', 'bytes */10');
});

it('uses dynamic manual accounts and subscription price/trial settings in wallet and subscriptions APIs', function (): void {
    $superAdmin = User::query()->role('super-admin')->firstOrFail();

    app(AdminOperationsService::class)->updateSettings($superAdmin, [
        'premium_monthly_poisha' => 12900,
        'trial_days' => 10,
        'bkash_number' => '01799-777777',
        'nagad_number' => '01899-888888',
    ]);

    $reader = fapitReader();
    Sanctum::actingAs($reader);

    $this->getJson('/api/v1/wallet')
        ->assertOk()
        ->assertJsonStructure(['balance_poisha', 'pending_topups', 'transactions', 'manual_accounts'])
        ->assertJsonPath('manual_accounts.bkash.number', '01799-777777')
        ->assertJsonPath('manual_accounts.nagad.number', '01899-888888');

    $this->getJson('/api/v1/subscriptions')
        ->assertOk()
        ->assertJsonPath('plan.price_poisha', 12900)
        ->assertJsonPath('plan.trial_days', 10)
        ->assertJsonPath('manual_accounts.bkash.number', '01799-777777');

    $this->postJson('/api/v1/subscriptions', [
        'action' => 'renew',
        'payment_method' => 'manual',
    ])
        ->assertCreated()
        ->assertJsonPath('order.total_poisha', 12900)
        ->assertJsonPath('manual_accounts.bkash.number', '01799-777777');
});

it('lists, shows, and replies to support tickets with ownership and privacy checks', function (): void {
    $owner = fapitReader();
    $other = fapitReader();
    $staff = User::factory()->create(['status' => 'active']);
    $staff->assignRole(['support', 'reader']);

    $ticket = SupportTicket::factory()->create([
        'user_id' => $owner->id,
        'subject' => 'Need invoice help',
        'status' => 'replied',
    ]);

    SupportMessage::query()->create([
        'support_ticket_id' => $ticket->id,
        'sender_id' => $owner->id,
        'sender_role' => 'reader',
        'body' => 'First message body',
    ]);
    SupportMessage::query()->create([
        'support_ticket_id' => $ticket->id,
        'sender_id' => $staff->id,
        'sender_role' => 'support',
        'body' => 'Support reply preview text',
    ]);

    Sanctum::actingAs($owner);
    $this->getJson('/api/v1/support/tickets')
        ->assertOk()
        ->assertJsonPath('data.0.id', $ticket->id)
        ->assertJsonPath('data.0.last_message.body', 'Support reply preview text')
        ->assertJsonPath('data.0.last_message_preview', 'Support reply preview text');

    $this->getJson('/api/v1/support/tickets/'.$ticket->id)
        ->assertOk()
        ->assertJsonPath('data.messages.0.body', 'First message body')
        ->assertJsonPath('data.messages.1.body', 'Support reply preview text');

    $this->postJson('/api/v1/support/tickets/'.$ticket->id.'/reply', ['body' => 'Reader follow up'])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Reader follow up')
        ->assertJsonPath('data.sender_role', 'reader');

    expect($ticket->fresh()->status)->toBe('open')
        ->and($ticket->messages()->count())->toBe(3);

    $this->postJson('/api/v1/support/tickets/'.$ticket->id.'/reply', ['body' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('body');

    Sanctum::actingAs($other);
    $this->getJson('/api/v1/support/tickets')
        ->assertOk()
        ->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/support/tickets/'.$ticket->id)->assertForbidden();
    $this->postJson('/api/v1/support/tickets/'.$ticket->id.'/reply', ['body' => 'Not mine'])
        ->assertForbidden();

    Sanctum::actingAs($staff);
    $this->getJson('/api/v1/support/tickets/'.$ticket->id)->assertOk();
});

it('submits book reports with validation and a 48 hour SLA due date', function (): void {
    $reader = fapitReader();
    $book = fapitBook();

    Sanctum::actingAs($reader);

    $this->postJson('/api/v1/reports', [
        'book_slug' => $book->slug,
        'reason' => 'copyright',
        'details' => 'This chapter duplicates copyrighted material without permission.',
        'evidence_url' => 'https://example.test/evidence',
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonStructure(['data' => ['id', 'status', 'sla_due_at']]);

    $report = Report::query()->where('reporter_id', $reader->id)->latest('id')->firstOrFail();
    expect($report->reportable_type)->toBe(Book::class)
        ->and($report->reportable_id)->toBe($book->id)
        ->and($report->reason)->toBe('copyright')
        ->and($report->sla_due_at)->not->toBeNull();
    expect(abs(now()->diffInHours($report->sla_due_at, false) - Report::SLA_HOURS))->toBeLessThan(0.1);

    $this->postJson('/api/v1/reports', [
        'book_id' => $book->id,
        'reason' => 'abuse',
        'details' => 'Short',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('details');

    $this->postJson('/api/v1/reports', [
        'book_slug' => $book->slug,
        'reason' => 'invalid-reason',
        'details' => 'A sufficiently detailed report description.',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');
});

it('updates and deletes owned collections and vocabulary entries only for their owners', function (): void {
    $owner = fapitReader();
    $other = fapitReader();
    $book = fapitBook();

    $collection = BookCollection::factory()->create(['user_id' => $owner->id, 'name' => 'Old shelf']);
    $collection->books()->attach($book->id, ['sort_order' => 1]);

    Sanctum::actingAs($other);
    $this->patchJson('/api/v1/collections/'.$collection->id, ['name' => 'Hacked'])
        ->assertForbidden();
    $this->deleteJson('/api/v1/collections/'.$collection->id)->assertForbidden();

    Sanctum::actingAs($owner);
    $this->patchJson('/api/v1/collections/'.$collection->id, [
        'name' => 'Updated shelf',
        'description' => 'New description',
        'is_public' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Updated shelf')
        ->assertJsonPath('data.description', 'New description')
        ->assertJsonPath('data.is_public', false);

    $this->patchJson('/api/v1/collections/'.$collection->id, ['name' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');

    $this->deleteJson('/api/v1/collections/'.$collection->id)
        ->assertOk()
        ->assertJsonPath('deleted', true);
    expect(BookCollection::query()->find($collection->id))->toBeNull();

    $entry = VocabularyEntry::query()->create([
        'user_id' => $owner->id,
        'book_id' => $book->id,
        'word' => 'অঙ্গীকার',
        'meaning_bn' => 'প্রতিশ্রুতি',
    ]);

    Sanctum::actingAs($other);
    $this->deleteJson('/api/v1/vocabulary/'.$entry->id)->assertForbidden();

    Sanctum::actingAs($owner);
    $this->deleteJson('/api/v1/vocabulary/'.$entry->id)
        ->assertOk()
        ->assertJsonPath('deleted', true);
    expect(VocabularyEntry::query()->find($entry->id))->toBeNull();
});

it('exposes the latest author application status without KYC details', function (): void {
    $reader = fapitReader();
    Sanctum::actingAs($reader);

    $this->getJson('/api/v1/author/application')
        ->assertOk()
        ->assertJsonPath('application', null)
        ->assertJsonPath('status', null)
        ->assertJsonPath('can_apply', true)
        ->assertJsonPath('roles', ['reader']);

    $author = Author::factory()->pending()->create([
        'user_id' => $reader->id,
        'pen_name' => 'Pending Author',
        'nid_number' => 'SECRET-NID-123456',
        'bkash_number' => '01799887766',
    ]);

    $this->getJson('/api/v1/author/application')
        ->assertOk()
        ->assertJsonPath('application.status', 'pending')
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('can_apply', false)
        ->assertDontSee('SECRET-NID-123456')
        ->assertDontSee('01799887766');

    $approvedAt = now()->subHour()->startOfSecond();
    $author->forceFill(['status' => 'approved', 'approved_at' => $approvedAt, 'rejection_reason' => null])->save();
    $reader->assignRole('author');

    $this->getJson('/api/v1/author/application')
        ->assertOk()
        ->assertJsonPath('application.status', 'approved')
        ->assertJsonPath('application.approved_at', $approvedAt->toIso8601String())
        ->assertJsonPath('can_apply', false);

    $author->forceFill(['status' => 'rejected', 'approved_at' => null, 'rejection_reason' => 'Sample pages unclear'])->save();
    $reader->removeRole('author');

    $this->getJson('/api/v1/author/application')
        ->assertOk()
        ->assertJsonPath('application.status', 'rejected')
        ->assertJsonPath('application.rejection_reason', 'Sample pages unclear')
        ->assertJsonPath('can_apply', true)
        ->assertDontSee('SECRET-NID-123456');
});
