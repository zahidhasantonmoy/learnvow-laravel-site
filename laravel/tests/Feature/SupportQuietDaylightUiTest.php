<?php

use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('renders all Support screens in Quiet Daylight across EN and BN with strict RBAC isolation', function (): void {
    $support = User::factory()->create([
        'name' => 'QA Support Staff',
        'email' => 'support-qd@learnvow.test',
        'locale' => 'en',
        'status' => 'active',
    ]);
    $support->assignRole('support');

    $allowedRoutes = [
        '/admin/support-tickets',
        '/admin/escalations',
        '/admin/reports',
        '/admin/reviews',
        '/admin/faqs',
        '/admin/sms-broadcast',
        '/admin/profile',
    ];

    foreach ($allowedRoutes as $uri) {
        $this->actingAs($support)
            ->withSession(['admin_2fa_verified_for_user' => $support->id])
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('#0F5C73', false)
            ->assertSee('#F6F8FA', false)
            ->assertSee('Support')
            ->assertDontSee('support.nav.')
            ->assertDontSee('support.tickets.');
    }

    // Strict boundary: NO Direct Hide / Unhide Book button for Support on /admin/reports
    $this->actingAs($support)
        ->withSession(['admin_2fa_verified_for_user' => $support->id])
        ->get('/admin/reports')
        ->assertOk()
        ->assertDontSee('Direct Hide / Unhide Book');

    // Switch to Bangla via POST /locale
    $this->actingAs($support)
        ->post('/locale', ['locale' => 'bn', 'redirect' => '/admin/support-tickets'])
        ->assertRedirect('/admin/support-tickets');

    foreach ($allowedRoutes as $uri) {
        $res = $this->actingAs($support->fresh())
            ->withSession(['admin_2fa_verified_for_user' => $support->id])
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'bn')
            ->assertDontSee('support.nav.')
            ->assertDontSee('support.tickets.')
            ->assertDontSee('support.reports.');

        if ($uri === '/admin/profile') {
            $res->assertSee('প্রোফাইল');
        } else {
            $res->assertSee('সাপোর্ট');
        }
    }

    // Strict RBAC: Admin / Super Admin pages stay 403 for Support
    foreach ([
        '/admin/settings',
        '/admin/users',
        '/admin/roles',
        '/admin/payments',
        '/admin/orders',
        '/admin/backups',
        '/admin/sms-gateway',
    ] as $restricted) {
        $this->actingAs($support->fresh())
            ->withSession(['admin_2fa_verified_for_user' => $support->id])
            ->get($restricted)
            ->assertForbidden();
    }
});
