<?php

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

it('seeds all seven launch roles and exactly one env-driven super-admin idempotently', function () {
    $this->seed(RolesAndSuperAdminSeeder::class);
    $this->seed(RolesAndSuperAdminSeeder::class);

    $expectedRoles = [
        'guest',
        'reader',
        'author',
        'admin',
        'super-admin',
        'support',
        'print-partner',
    ];

    expect(Role::pluck('name')->sort()->values()->all())
        ->toEqual(collect($expectedRoles)->sort()->values()->all());

    $superAdmins = User::role('super-admin')->get();
    expect($superAdmins)->toHaveCount(1);
    expect($superAdmins->first()->email)->toBe(config('learnvow.super_admin.email'));
    expect($superAdmins->first()->status)->toBe('active');
});

it('enforces admin limits versus super-admin privileges', function () {
    $this->seed(RolesAndSuperAdminSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $superAdmin = User::role('super-admin')->firstOrFail();

    expect($admin->can('payments.verify-manual'))->toBeTrue();
    expect($admin->can('books.approve'))->toBeTrue();
    expect($admin->can('authors.approve'))->toBeTrue();

    expect($admin->can('payouts.approve'))->toBeFalse();
    expect($admin->can('settings.manage'))->toBeFalse();
    expect($admin->can('pricing.manage'))->toBeFalse();
    expect($admin->can('roles.manage'))->toBeFalse();

    expect($superAdmin->can('payouts.approve'))->toBeTrue();
    expect($superAdmin->can('settings.manage'))->toBeTrue();
    expect($superAdmin->can('pricing.manage'))->toBeTrue();
    expect($superAdmin->can('roles.manage'))->toBeTrue();
});

it('serves the filament admin login page and protects the admin panel by role and status', function () {
    $this->seed(RolesAndSuperAdminSeeder::class);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('LearnVow Admin');

    $this->get('/admin')
        ->assertRedirect('/admin/login');

    $panel = Filament::getPanel('admin');

    $superAdmin = User::role('super-admin')->firstOrFail();
    $activeAdmin = User::factory()->create(['status' => 'active']);
    $activeAdmin->assignRole('admin');

    $suspendedAdmin = User::factory()->create(['status' => 'suspended']);
    $suspendedAdmin->assignRole('admin');

    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $author = User::factory()->create(['status' => 'active']);
    $author->assignRole(['reader', 'author']);

    expect($superAdmin->canAccessPanel($panel))->toBeTrue();
    expect($activeAdmin->canAccessPanel($panel))->toBeTrue();
    expect($suspendedAdmin->canAccessPanel($panel))->toBeFalse();
    expect($reader->canAccessPanel($panel))->toBeFalse();
    expect($author->canAccessPanel($panel))->toBeFalse();
});

it('configures the r2 disk with private local fallback and scout database driver', function () {
    expect(config('scout.driver'))->toBe('database');

    $r2Config = config('filesystems.disks.r2');
    expect($r2Config['visibility'])->toBe('private');
    expect($r2Config['driver'])->toBe('local');

    Storage::fake('r2');
    Storage::disk('r2')->put('samples/chapter-1.txt', 'LearnVow private content');
    expect(Storage::disk('r2')->get('samples/chapter-1.txt'))->toBe('LearnVow private content');
});

it('exposes security headers, robots policy, and sanctum api endpoints', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $robots = file_get_contents(public_path('robots.txt'));
    expect($robots)
        ->toContain('User-agent: OAI-SearchBot')
        ->toContain('User-agent: PerplexityBot')
        ->toContain('User-agent: ClaudeBot')
        ->toContain('User-agent: Google-Extended')
        ->toContain("User-agent: GPTBot\nDisallow: /")
        ->toContain("User-agent: CCBot\nDisallow: /")
        ->toContain("User-agent: Bytespider\nDisallow: /")
        ->toContain('Disallow: /reader/')
        ->toContain('Disallow: /admin/')
        ->toContain('Disallow: /api/');

    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJson(['status' => 'ok', 'version' => 'v1']);

    $this->getJson('/api/v1/me')->assertUnauthorized();

    $reader = User::factory()->create();
    Sanctum::actingAs($reader);

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('email', $reader->email);
});
