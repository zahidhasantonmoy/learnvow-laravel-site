<?php

use App\Filament\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AdminOperationsService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function makeSuperAdminUser(bool $withMfa = true): User
{
    $user = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->firstOrFail();
    $user->forceFill([
        'status' => 'active',
        'app_authentication_secret' => $withMfa ? 'JBSWY3DPEHPK3PXP' : null,
    ])->save();

    return $user;
}

function makeAdminUserForSuperQa(): User
{
    $user = User::factory()->create([
        'email' => 'qa.admin.supercheck@learnvow.test',
        'status' => 'active',
    ]);
    $user->forceFill([
        'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
    ])->save();
    $user->assignRole(['reader', 'admin']);

    return $user;
}

test('SUPER-002: 2FA is optional (not forced) on login and can be toggled/set up from /admin/profile', function (): void {
    // Super Admin without TOTP setup can access /admin/settings and toggle 2FA from /admin/profile
    $unconfiguredSuper = makeSuperAdminUser(withMfa: false);

    $this->actingAs($unconfiguredSuper)
        ->get('/admin/settings')
        ->assertOk();

    $this->actingAs($unconfiguredSuper)
        ->get('/admin/profile')
        ->assertOk()
        ->assertSee('Two-factor authentication', false);

    // Configured Super Admin can also access /admin/settings cleanly
    $configuredSuper = makeSuperAdminUser(withMfa: true);

    $this->actingAs($configuredSuper)
        ->get('/admin/settings')
        ->assertOk();
});

test('SUPER-001: Role create/delete works for Super Admin while core 7 roles cannot be deleted and Admin gets 403', function (): void {
    $superAdmin = makeSuperAdminUser();
    $admin = makeAdminUserForSuperQa();

    // Super Admin can access /admin/roles and /admin/roles/create
    $this->actingAs($superAdmin)
        ->withSession(['admin_2fa_verified_for_user' => $superAdmin->id])
        ->get('/admin/roles')
        ->assertOk()
        ->assertSee('New role');

    $this->actingAs($superAdmin)
        ->withSession(['admin_2fa_verified_for_user' => $superAdmin->id])
        ->get('/admin/roles/create')
        ->assertOk();

    // Admin cannot access /admin/roles/create (403)
    $this->flushSession();
    $this->actingAs($admin)
        ->get('/admin/roles/create')
        ->assertForbidden();

    // Core 7 roles cannot be deleted even by Super Admin
    foreach (config('learnvow.roles', []) as $coreRoleName) {
        $coreRole = Role::query()->where('name', $coreRoleName)->firstOrFail();
        expect($superAdmin->can('delete', $coreRole))->toBeFalse();
    }

    // Custom [TEST] role CAN be created and deleted by Super Admin, never by Admin
    $customRole = Role::query()->create(['name' => '[TEST] Temp Role', 'guard_name' => 'web']);
    expect($superAdmin->can('delete', $customRole))->toBeTrue()
        ->and($admin->can('delete', $customRole))->toBeFalse();

    $customRole->delete();
    expect(Role::query()->where('name', '[TEST] Temp Role')->exists())->toBeFalse();
});

test('SUPER-006: All Super Admin pages load (200) for Super Admin and return 403 for Admin', function (): void {
    $superAdmin = makeSuperAdminUser();
    $admin = makeAdminUserForSuperQa();

    $superPages = [
        '/admin/pool',
        '/admin/maintenance',
        '/admin/backups',
        '/admin/protection',
        '/admin/ai-features',
        '/admin/settings',
    ];

    foreach ($superPages as $url) {
        $this->flushSession();
        $this->actingAs($superAdmin)
            ->get($url)
            ->assertOk();

        $this->flushSession();
        $this->actingAs($admin)
            ->get($url)
            ->assertForbidden();
    }

    // Alias /admin/subscription-pool redirects Super Admin to /admin/pool and 403s Admin
    $this->flushSession();
    $this->actingAs($superAdmin)
        ->get('/admin/subscription-pool')
        ->assertRedirect('/admin/pool');

    $this->flushSession();
    $this->actingAs($admin)
        ->get('/admin/subscription-pool')
        ->assertForbidden();
});

test('SUPER-005 & SUPER-008: Audit Log formats before -> after diff, shows actor email, and renders full expandable detail', function (): void {
    $superAdmin = makeSuperAdminUser();

    app(AdminOperationsService::class)->updateSettings(
        actor: $superAdmin,
        input: [
            'grace_days' => 5,
            'default_currency' => 'BDT',
            'supported_countries' => 'BD,GB',
        ],
        ip: '127.0.0.1',
        userAgent: 'PestQA/1.0',
    );

    $log = AuditLog::query()->where('action', 'settings.updated')->latest('id')->firstOrFail();

    $summary = AuditLogResource::formatDiffSummary($log);
    expect($summary)->toContain('grace_days: 3 → 5')
        ->toContain('supported_countries: BD → BD,GB');

    $detailHtml = AuditLogResource::renderDetailHtml($log)->toHtml();
    expect($detailHtml)->toContain($superAdmin->email)
        ->toContain('Before')
        ->toContain('After')
        ->toContain('grace_days');

    $this->actingAs($superAdmin)
        ->withSession(['admin_2fa_verified_for_user' => $superAdmin->id])
        ->get('/admin/audit-logs')
        ->assertOk()
        ->assertSee('grace_days: 3 → 5')
        ->assertSee($superAdmin->email);
});

test('SUPER-009: Failed sign-in attempts are written to audit_logs', function (): void {
    $reader = User::factory()->create([
        'email' => 'failed.signin@learnvow.test',
        'status' => 'active',
    ]);

    Event::dispatch(new Failed('web', $reader, ['email' => 'failed.signin@learnvow.test', 'password' => 'wrong']));

    $log = AuditLog::query()->where('action', 'auth.login_failed')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe($reader->id)
        ->and($log->after['identifier'] ?? null)->toBe('failed.signin@learnvow.test')
        ->and($log->after['reason'] ?? null)->toBe('invalid_credentials');
});

test('SUPER-010: Settings page uses consistent poisha spelling, flags placeholder merchant numbers, and validates input', function (): void {
    $superAdmin = makeSuperAdminUser();

    $html = $this->actingAs($superAdmin)
        ->withSession(['admin_2fa_verified_for_user' => $superAdmin->id])
        ->get('/admin/settings')
        ->assertOk()
        ->getContent();

    expect($html)->toContain('poisha')
        ->not->toContain('paisa')
        ->not->toContain('Paisa')
        ->toContain('placeholder test values');

    // Invalid value throws ValidationException
    expect(fn () => app(AdminOperationsService::class)->updateSettings($superAdmin, ['default_currency' => 'INVALID']))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});

test('SUPER-013: UserResource activate action requires confirmation modal', function (): void {
    $source = file_get_contents(app_path('Filament/Resources/UserResource.php'));
    expect($source)->toContain("Action::make('activate')")
        ->toContain('Reactivate user account?');
});
