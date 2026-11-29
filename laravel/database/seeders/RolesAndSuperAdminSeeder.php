<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndSuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'books.browse',
            'books.read-free',
            'books.buy',
            'books.read-premium',
            'books.publish',
            'books.approve',
            'books.delete',
            'books.hide-reported',
            'authors.approve',
            'earnings.view-own',
            'earnings.view-all',
            'payments.verify-manual',
            'payouts.approve',
            'settings.manage',
            'pricing.manage',
            'roles.manage',
            'orders.manage',
            'coupons.manage',
            'refunds.manage',
            'users.manage',
            'content.manage',
            'support.reply',
            'reports.review',
            'print-orders.view-assigned',
            'print-orders.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $rolePermissions = [
            // Guest is implicit (unauthenticated) — seeded as a system role for completeness.
            'guest' => [
                'books.browse',
            ],
            'reader' => [
                'books.browse',
                'books.read-free',
                'books.buy',
                'books.read-premium',
            ],
            // Author is an ADD-ON role on the same Reader account.
            'author' => [
                'books.browse',
                'books.read-free',
                'books.buy',
                'books.read-premium',
                'books.publish',
                'earnings.view-own',
            ],
            // Admin CANNOT change settings, prices, the 80% share, roles, or approve payouts.
            'admin' => [
                'books.browse',
                'books.read-free',
                'books.approve',
                'books.hide-reported',
                'authors.approve',
                'payments.verify-manual',
                'orders.manage',
                'coupons.manage',
                'refunds.manage',
                'users.manage',
                'content.manage',
                'support.reply',
                'reports.review',
                'print-orders.view-assigned',
                'print-orders.manage',
            ],
            // Super Admin has full control (enforced both via permissions and Gate::before).
            'super-admin' => $permissions,
            // Support / Moderator: reply to support, review reports, hide reported books.
            'support' => [
                'books.browse',
                'books.hide-reported',
                'support.reply',
                'reports.review',
            ],
            // Print Partner: external; sees ONLY assigned print orders.
            'print-partner' => [
                'print-orders.view-assigned',
            ],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($perms);
        }

        $this->seedSuperAdmin();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    private function seedSuperAdmin(): void
    {
        $name = config('learnvow.super_admin.name');
        $email = config('learnvow.super_admin.email');
        $phone = config('learnvow.super_admin.phone');
        $password = config('learnvow.super_admin.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            if (app()->isProduction()) {
                throw new RuntimeException('SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD must be set in .env before seeding in production.');
            }

            $this->command?->warn('Skipped Super Admin seeding: set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD in .env.');

            return;
        }

        // Enforce invariant: exactly ONE super-admin account ever.
        $existingSuperAdmin = User::role('super-admin')->first();

        if ($existingSuperAdmin !== null) {
            $existingSuperAdmin->forceFill([
                'name' => $name,
                'email' => $email,
                'phone' => $phone ?: $existingSuperAdmin->phone,
                'password' => Hash::make($password),
                'status' => 'active',
            ])->save();

            return;
        }

        $superAdmin = User::query()->firstOrNew(['email' => $email]);
        $superAdmin->forceFill([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => $superAdmin->email_verified_at ?? now(),
            'phone' => $phone ?: null,
            'phone_verified_at' => $phone ? ($superAdmin->phone_verified_at ?? now()) : null,
            'password' => Hash::make($password),
            'locale' => $superAdmin->locale ?? 'en',
            'country' => $superAdmin->country ?? 'BD',
            'plan' => $superAdmin->plan ?? 'free',
            'status' => 'active',
        ])->save();

        $superAdmin->syncRoles(['super-admin', 'reader']);
    }
}
