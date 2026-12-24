<?php

use App\Jobs\SendOtpJob;
use App\Models\Book;
use App\Models\Device;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\DeviceService;
use App\Services\EntitlementService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('registers and logs in via phone OTP on API with queued job, auto reader role, and one account per phone', function () {
    Bus::fake();

    $this->postJson('/api/v1/auth/otp', ['phone' => '01755112233'])
        ->assertStatus(202)
        ->assertJsonPath('phone', '+8801755112233');

    $dispatchedCode = null;
    Bus::assertDispatched(SendOtpJob::class, function (SendOtpJob $job) use (&$dispatchedCode): bool {
        $dispatchedCode = $job->code;

        return $job->phone === '+8801755112233' && preg_match('/^\d{6}$/', $job->code) === 1;
    });

    $verifyResponse = $this->postJson('/api/v1/auth/otp/verify', [
        'phone' => '+880 1755-112233',
        'code' => $dispatchedCode,
        'name' => 'Farhana Akter',
        'device_id' => 'android-pixel-1',
        'device_name' => 'Pixel 8',
        'platform' => 'android',
    ]);

    $verifyResponse->assertOk()
        ->assertJsonPath('is_new_user', true)
        ->assertJsonPath('user.phone', '+8801755112233')
        ->assertJsonPath('user.roles', ['reader']);

    $token = $verifyResponse->json('token');
    expect($token)->toBeString()->not->toBeEmpty();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->withHeader('X-Device-Id', 'android-pixel-1')
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('phone', '+8801755112233');

    // Second OTP login with alternate local format resolves to the SAME single account (after 3-min cooldown)
    $this->travel(4)->minutes();
    $this->postJson('/api/v1/auth/otp', ['phone' => '8801755112233'])->assertStatus(202);
    $secondCode = null;
    Bus::assertDispatched(SendOtpJob::class, function (SendOtpJob $job) use (&$secondCode): bool {
        $secondCode = $job->code;

        return true;
    });

    $this->postJson('/api/v1/auth/otp/verify', [
        'phone' => '01755112233',
        'code' => $secondCode,
        'device_id' => 'android-pixel-1',
    ])->assertOk()
        ->assertJsonPath('is_new_user', false);

    expect(User::query()->where('phone', '+8801755112233')->count())->toBe(1);
});

it('logs in via web cookie session using phone OTP and optional email or Google Socialite', function () {
    Bus::fake();

    $this->get('/login')->assertOk();

    $this->post('/login/otp', ['phone' => '01811223344'])
        ->assertRedirect('/login');

    $code = null;
    Bus::assertDispatched(SendOtpJob::class, function (SendOtpJob $job) use (&$code): bool {
        $code = $job->code;

        return $job->phone === '+8801811223344';
    });

    $this->post('/login/otp/verify', [
        'phone' => '01811223344',
        'code' => $code,
        'device_id' => 'web-browser-01',
    ])->assertRedirect('/');

    $this->assertAuthenticated();
    expect(auth()->user()->hasRole('reader'))->toBeTrue();

    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();

    // Optional Email + Password alternate
    $emailUser = User::factory()->create([
        'email' => 'reader.email@learnvow.test',
        'password' => Hash::make('StrongPass123!'),
    ]);
    $emailUser->assignRole('reader');

    $this->post('/login/email', [
        'email' => 'reader.email@learnvow.test',
        'password' => 'StrongPass123!',
        'device_id' => 'web-browser-02',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($emailUser);
    $this->post('/logout');

    // Optional Google Socialite alternate
    $googleSocialiteUser = new SocialiteUser();
    $googleSocialiteUser->map([
        'id' => 'google-uid-999',
        'email' => 'google.reader@learnvow.test',
        'name' => 'Google Reader',
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($googleSocialiteUser);

    $this->get('/auth/google/callback')->assertRedirect('/');
    $this->assertAuthenticated();
    expect(auth()->user()->google_id)->toBe('google-uid-999');
    expect(auth()->user()->hasRole('reader'))->toBeTrue();
});

it('rate limits OTP requests per phone (60s cooldown) and per IP (10/min)', function () {
    Bus::fake();

    // First OTP for phone succeeds (202); immediate resend within 180s returns 429 + retry_after
    $this->postJson('/api/v1/auth/otp', ['phone' => '01911000001'])
        ->assertStatus(202)
        ->assertJsonPath('resend_available_in', 180);

    $this->postJson('/api/v1/auth/otp', ['phone' => '01911000001'])
        ->assertStatus(429)
        ->assertJsonStructure(['message', 'retry_after']);

    // Different phones still work until per-IP limit (10/min) is reached (2 requests already made above)
    for ($i = 2; $i <= 9; $i++) {
        $this->postJson('/api/v1/auth/otp', ['phone' => '0191100000'.$i])->assertStatus(202);
    }

    // 11th request from same IP hits per-IP rate limit even with a brand new phone
    $this->postJson('/api/v1/auth/otp', ['phone' => '01911000099'])->assertStatus(429);
});

it('blocks banned and suspended users from login, active sessions, and premium access', function () {
    Bus::fake();

    $banned = User::factory()->create([
        'phone' => '+8801700998877',
        'email' => 'banned@learnvow.test',
        'password' => Hash::make('Password123!'),
        'status' => 'banned',
        'plan' => 'premium',
    ]);
    $banned->assignRole('reader');

    $suspended = User::factory()->create([
        'phone' => '+8801700998866',
        'email' => 'suspended@learnvow.test',
        'password' => Hash::make('Password123!'),
        'status' => 'suspended',
        'plan' => 'premium',
    ]);
    $suspended->assignRole('reader');

    // Cannot request OTP or login with email
    $this->postJson('/api/v1/auth/otp', ['phone' => '01700998877'])->assertForbidden();
    $this->postJson('/api/v1/auth/otp', ['phone' => '01700998866'])->assertForbidden();

    $this->postJson('/api/v1/auth/login', [
        'email' => 'banned@learnvow.test',
        'password' => 'Password123!',
    ])->assertForbidden();

    $this->post('/login/email', [
        'email' => 'banned@learnvow.test',
        'password' => 'Password123!',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    // Active API token immediately blocked by EnsureAccountIsActive middleware
    Sanctum::actingAs($banned);
    $this->getJson('/api/v1/me')->assertForbidden();

    // Active web session immediately logged out by EnsureAccountIsActive middleware
    $this->actingAs($suspended, 'web')
        ->get('/become-author')
        ->assertRedirect('/login');
    $this->assertGuest('web');

    // Premium access blocked for banned & suspended accounts even if subscription row is active
    $plan = SubscriptionPlan::factory()->create();
    $paidBook = Book::factory()->create(['is_free' => false, 'is_subscription_included' => true]);

    Subscription::factory()->create(['user_id' => $banned->id, 'subscription_plan_id' => $plan->id, 'status' => 'active']);
    Subscription::factory()->create(['user_id' => $suspended->id, 'subscription_plan_id' => $plan->id, 'status' => 'active']);

    $entitlements = app(EntitlementService::class);
    expect($entitlements->userCanAccessBook($banned, $paidBook))->toBeFalse();
    expect($entitlements->userCanAccessBook($suspended, $paidBook))->toBeFalse();
});

it('enforces a maximum of 3 active devices per user and lets Super Admin revoke a device', function () {
    $superAdmin = User::role('super-admin')->firstOrFail();

    $reader = User::factory()->create([
        'email' => 'devices@learnvow.test',
        'password' => Hash::make('Password123!'),
    ]);
    $reader->assignRole('reader');

    // Log in on 3 distinct devices
    foreach (['dev-1', 'dev-2', 'dev-3'] as $deviceId) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'devices@learnvow.test',
            'password' => 'Password123!',
            'device_id' => $deviceId,
            'platform' => 'android',
        ])->assertOk();
    }

    expect(Device::query()->where('user_id', $reader->id)->active()->count())->toBe(3);

    // 4th distinct device MUST be rejected
    $this->postJson('/api/v1/auth/login', [
        'email' => 'devices@learnvow.test',
        'password' => 'Password123!',
        'device_id' => 'dev-4',
        'platform' => 'web',
    ])->assertStatus(422)
        ->assertJsonPath('error', 'device_limit_exceeded');

    // Super Admin revokes dev-1
    $device1 = Device::query()->where('user_id', $reader->id)->where('device_id', 'dev-1')->firstOrFail();
    expect($superAdmin->can('revoke', $device1))->toBeTrue();

    app(DeviceService::class)->revoke($device1, $superAdmin);
    expect($device1->fresh()->revoked_at)->not->toBeNull();
    expect(Device::query()->where('user_id', $reader->id)->active()->count())->toBe(2);

    // Now the 4th device can sign in cleanly
    $this->postJson('/api/v1/auth/login', [
        'email' => 'devices@learnvow.test',
        'password' => 'Password123!',
        'device_id' => 'dev-4',
        'platform' => 'web',
    ])->assertOk();

    expect(Device::query()->where('user_id', $reader->id)->active()->count())->toBe(3);
});
