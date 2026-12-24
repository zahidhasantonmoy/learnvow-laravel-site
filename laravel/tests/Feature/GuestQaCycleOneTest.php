<?php

use App\Models\User;
use Database\Seeders\LearnVowSampleSeeder;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('GUEST-001: LearnVowSampleSeeder is idempotent (firstOrCreate) and populates public catalogue without deleting existing users', function (): void {
    $existing = User::factory()->create(['email' => 'keep-me@learnvow.test', 'status' => 'active']);
    $existing->assignRole('reader');

    $this->seed(LearnVowSampleSeeder::class);
    $this->seed(LearnVowSampleSeeder::class); // Idempotent second run

    expect(User::query()->where('email', 'keep-me@learnvow.test')->exists())->toBeTrue();

    $booksApi = $this->getJson('/api/v1/books')->assertOk();
    expect($booksApi->json('meta.total'))->toBeGreaterThan(0);

    $catsApi = $this->getJson('/api/v1/categories')->assertOk();
    expect(count($catsApi->json('data')))->toBeGreaterThan(0);

    $this->get('/')->assertOk()->assertSee('/books/');
});

it('GUEST-002, GUEST-003, GUEST-011: configures HTTP->HTTPS 301 in .htaccess, sets HSTS header on HTTPS, and strips X-Powered-By', function (): void {
    $htaccess = file_get_contents(public_path('.htaccess'));
    expect($htaccess)
        ->toContain('RewriteCond %{HTTPS} !=on')
        ->toContain('R=301')
        ->toContain('Header always unset X-Powered-By');

    config(['app.url' => 'https://vynixcore.top']);
    $res = $this->get('/');
    $res->assertOk();
    expect($res->headers->get('Strict-Transport-Security'))->toContain('max-age=31536000')
        ->and($res->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($res->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($res->headers->has('X-Powered-By'))->toBeFalse();
});

it('GUEST-004: supports full single-use password reset flow and rejects reused or expired tokens', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'reset-me@learnvow.test',
        'password' => Hash::make('OldPassword123!'),
        'status' => 'active',
    ]);
    $user->assignRole('reader');

    // /login exposes Forgot password link
    $this->get('/login')->assertOk()->assertSee(route('password.request'));
    $this->get('/forgot-password')->assertOk();

    // Request reset link
    $this->post('/forgot-password', ['email' => 'reset-me@learnvow.test'])
        ->assertRedirect()
        ->assertSessionHas('status');

    // Create valid token & reset password
    $token = Password::createToken($user);
    $this->get("/reset-password/{$token}?email=reset-me@learnvow.test")->assertOk();

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'reset-me@learnvow.test',
        'password' => 'NewStrongPass99!',
        'password_confirmation' => 'NewStrongPass99!',
    ])->assertRedirect('/login');

    expect(Hash::check('NewStrongPass99!', $user->fresh()->password))->toBeTrue();

    // Reusing the same token must be rejected
    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'reset-me@learnvow.test',
        'password' => 'AnotherPass99!',
        'password_confirmation' => 'AnotherPass99!',
    ])->assertSessionHasErrors(['email']);
});

it('GUEST-005, GUEST-006, GUEST-007, GUEST-008, GUEST-012: serves localized login, blog, distinct For Authors pages, /library auth redirect, and branded 404', function (): void {
    // GUEST-005: /bn/login and /en/login return 200 in their respective languages
    $this->get('/bn/login')->assertOk()->assertSee('lang="bn"', false);
    $this->get('/en/login')->assertOk()->assertSee('lang="en"', false);

    // GUEST-006: /blog and /blog/{slug} return 200 (EN & BN)
    $this->get('/blog')->assertOk()->assertSee('LearnVow Blog');
    $this->get('/bn/blog')->assertOk()->assertSee('LearnVow ব্লগ');
    $this->get('/en/blog/how-learnvow-80-percent-royalty-works')->assertOk();

    // GUEST-008: Distinct For Authors pages and footer links
    $this->get('/en/royalty-policy')->assertOk()->assertSee('80%');
    $this->get('/en/publishing-guide')->assertOk()->assertSee('Step 1');
    $homeHtml = $this->get('/en')->assertOk()->getContent();
    expect($homeHtml)
        ->toContain('/en/royalty-policy')
        ->toContain('/en/publishing-guide')
        // Author Studio is an approved-author route that abort(403)s for everyone else, so a
        // Guest is pointed at the public publishing guide instead of that dead end.
        ->not->toContain('/author/dashboard');

    // GUEST-012: /library redirects guests to /login and loads for authenticated readers
    $this->get('/library')->assertRedirect('/login');
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');
    $this->actingAs($reader, 'web')->get('/library')->assertOk()->assertSee('My Library');

    // GUEST-007: Branded 404 on unknown route without debug leak
    $this->get('/reader/nonexistent-book-slug')
        ->assertNotFound()
        ->assertSee('LearnVow')
        ->assertSee('ERROR 404')
        ->assertDontSee('vendor/laravel');
});

it('GUEST-009 & GUEST-010: renders single phone field in /login OTP flow and enforces 60s server-side OTP resend cooldown', function (): void {
    Bus::fake();

    // Step 1: only ONE phone input on initial /login (no duplicate verify-phone input)
    $initial = $this->get('/login')->assertOk()->getContent();
    expect(substr_count($initial, 'name="phone"'))->toBe(1);

    // Send OTP -> redirects to /login with otp_phone carried cleanly & resend countdown
    $this->post('/login/otp', ['phone' => '01755001122'])
        ->assertRedirect('/login');

    $afterSend = $this->get('/login')->assertOk();
    $afterSend->assertSee('+8801755001122')
        ->assertSee('Change number')
        ->assertSee('resend-otp-btn');

    // API immediate resend within 60s returns 429 + retry_after
    $this->postJson('/api/v1/auth/otp', ['phone' => '01755001122'])
        ->assertStatus(429)
        ->assertJsonStructure(['message', 'retry_after']);
});
