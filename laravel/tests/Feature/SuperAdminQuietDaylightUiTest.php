<?php

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('renders all 13 Super Admin screens in Quiet Daylight theme across EN and BN with zero raw translation keys', function (): void {
    $superAdmin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->firstOrFail();
    $superAdmin->forceFill([
        'locale' => 'en',
        'status' => 'active',
    ])->save();

    $routes = [
        '/admin',
        '/admin/settings',
        '/admin/roles',
        '/admin/users',
        '/admin/author-payouts',
        '/admin/audit-logs',
        '/admin/pool',
        '/admin/devices',
        '/admin/backups',
        '/admin/sms-gateway',
        '/admin/protection',
        '/admin/maintenance',
        '/admin/ai-features',
    ];

    foreach ($routes as $uri) {
        $enResponse = $this->actingAs($superAdmin)
            ->withSession(['admin_2fa_verified_for_user' => $superAdmin->id])
            ->get($uri);

        $enResponse->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('#0F5C73', false)
            ->assertSee('#F6F8FA', false)
            ->assertSee('Super Admin')
            ->assertDontSee('admin.nav.')
            ->assertDontSee('admin.settings.');
    }

    // Switch locale to Bangla via the existing POST /locale endpoint
    $this->actingAs($superAdmin)
        ->post('/locale', [
            'locale' => 'bn',
            'redirect' => '/admin/settings',
        ])
        ->assertRedirect('/admin/settings');

    $superAdmin->refresh();
    expect($superAdmin->locale)->toBe('bn');

    foreach ($routes as $uri) {
        $bnResponse = $this->actingAs($superAdmin)
            ->withSession(['admin_2fa_verified_for_user' => $superAdmin->id])
            ->get($uri);

        $bnResponse->assertOk()
            ->assertHeader('Content-Language', 'bn')
            ->assertSee('সুপার অ্যাডমিন')
            ->assertSee('বাংলা')
            ->assertDontSee('admin.nav.')
            ->assertDontSee('admin.settings.')
            ->assertDontSee('admin.pool.')
            ->assertDontSee('admin.protection.');
    }
});

it('keeps Admin role blocked (403) from Super Admin-only pages in both EN and BN', function (): void {
    $admin = User::factory()->create([
        'email' => 'ops-admin-qd@learnvow.test',
        'locale' => 'bn',
        'status' => 'active',
    ]);
    $admin->assignRole('admin');

    $restricted = [
        '/admin/settings',
        '/admin/roles',
        '/admin/users',
        '/admin/pool',
        '/admin/devices',
        '/admin/backups',
        '/admin/sms-gateway',
        '/admin/protection',
        '/admin/maintenance',
        '/admin/ai-features',
    ];

    foreach ($restricted as $uri) {
        $this->actingAs($admin)
            ->withSession(['admin_2fa_verified_for_user' => $admin->id])
            ->get($uri)
            ->assertForbidden();
    }
});
