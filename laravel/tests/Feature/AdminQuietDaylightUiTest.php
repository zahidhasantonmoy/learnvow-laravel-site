<?php

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('renders all 15 Admin screens in Quiet Daylight across EN and BN with strict Super Admin isolation', function (): void {
    $admin = User::factory()->create([
        'name' => 'QA Ops Admin',
        'email' => 'admin-qd@learnvow.test',
        'locale' => 'en',
        'status' => 'active',
    ]);
    $admin->assignRole('admin');

    $adminRoutes = [
        '/admin',
        '/admin/payments',
        '/admin/books',
        '/admin/authors',
        '/admin/orders',
        '/admin/transactions',
        '/admin/subscriptions',
        '/admin/readers',
        '/admin/print-orders',
        '/admin/author-payouts',
        '/admin/coupons',
        '/admin/categories',
        '/admin/banners',
        '/admin/pages',
        '/admin/author-promotions',
    ];

    foreach ($adminRoutes as $uri) {
        $this->actingAs($admin)
            ->withSession(['admin_2fa_verified_for_user' => $admin->id])
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('#0F5C73', false)
            ->assertSee('#F6F8FA', false)
            ->assertSee('Admin')
            ->assertDontSee('admin.nav.')
            ->assertDontSee('admin.resources.')
            ->assertDontSee('admin.ops.');
    }

    // Switch to Bangla via POST /locale
    $this->actingAs($admin)
        ->post('/locale', ['locale' => 'bn', 'redirect' => '/admin'])
        ->assertRedirect('/admin');

    foreach ($adminRoutes as $uri) {
        $this->actingAs($admin->fresh())
            ->withSession(['admin_2fa_verified_for_user' => $admin->id])
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'bn')
            ->assertSee('অ্যাডমিন')
            ->assertDontSee('admin.nav.')
            ->assertDontSee('admin.resources.')
            ->assertDontSee('admin.ops.');
    }

    // Super Admin-only pages stay strictly 403 for Admin
    foreach ([
        '/admin/settings',
        '/admin/roles',
        '/admin/users',
        '/admin/audit-logs',
        '/admin/pool',
        '/admin/devices',
        '/admin/backups',
        '/admin/sms-gateway',
        '/admin/protection',
        '/admin/maintenance',
        '/admin/ai-features',
    ] as $restricted) {
        $this->actingAs($admin->fresh())
            ->withSession(['admin_2fa_verified_for_user' => $admin->id])
            ->get($restricted)
            ->assertForbidden();
    }
});
