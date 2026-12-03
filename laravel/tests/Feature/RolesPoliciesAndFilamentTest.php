<?php

use App\Models\Author;
use App\Models\AuthorPayout;
use App\Models\Book;
use App\Models\Payment;
use App\Models\PrintOrder;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Services\RoleManagementService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('enforces exact 7-role Laravel policies per docs/03-roles-and-permissions.md', function () {
    $superAdmin = User::role('super-admin')->firstOrFail();

    $admin = User::factory()->create();
    $admin->assignRole(['admin', 'reader']);

    $reader = User::factory()->create();
    $reader->assignRole('reader');

    $authorUser = User::factory()->create();
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);

    $otherAuthorUser = User::factory()->create();
    $otherAuthorUser->assignRole(['reader', 'author']);
    $otherAuthor = Author::factory()->create(['user_id' => $otherAuthorUser->id, 'status' => 'approved']);

    $support = User::factory()->create();
    $support->assignRole('support');

    $printPartnerA = User::factory()->create();
    $printPartnerA->assignRole('print-partner');

    $printPartnerB = User::factory()->create();
    $printPartnerB->assignRole('print-partner');

    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published', 'is_free' => false]);
    $payment = Payment::factory()->create();
    $payout = AuthorPayout::factory()->create(['author_id' => $author->id]);
    $report = Report::factory()->create(['reportable_type' => Book::class, 'reportable_id' => $book->id]);
    $review = Review::factory()->create(['book_id' => $book->id]);
    $assignedPrintOrder = PrintOrder::factory()->create(['assigned_partner_id' => $printPartnerA->id]);
    $otherPrintOrder = PrintOrder::factory()->create(['assigned_partner_id' => $printPartnerB->id]);

    // Reader cannot approve books, approve authors, verify TrxID, publish, or approve payouts
    expect($reader->can('approve', $book))->toBeFalse();
    expect($reader->can('approve', $author))->toBeFalse();
    expect($reader->can('verify', $payment))->toBeFalse();
    expect($reader->can('publish', Book::class))->toBeFalse();
    expect($reader->can('approve', $payout))->toBeFalse();
    expect($reader->can('buy', $book))->toBeTrue();

    // Author can publish, edit own book, see own earnings — cannot buy own book, approve books, or see other author's earnings
    expect($authorUser->can('publish', Book::class))->toBeTrue();
    expect($authorUser->can('update', $book))->toBeTrue();
    expect($authorUser->can('viewEarnings', $author))->toBeTrue();
    expect($authorUser->can('viewEarnings', $otherAuthor))->toBeFalse();
    expect($authorUser->can('buy', $book))->toBeFalse();
    expect($authorUser->can('approve', $book))->toBeFalse();
    expect($authorUser->can('approve', $payout))->toBeFalse();

    // Admin CAN verify TrxID & approve books/authors — CANNOT approve payouts, change settings/prices/share, manage roles, or delete books
    expect($admin->can('verify', $payment))->toBeTrue();
    expect($admin->can('approve', $book))->toBeTrue();
    expect($admin->can('approve', $author))->toBeTrue();
    expect($admin->can('hideReported', $book))->toBeTrue();
    expect($admin->can('approve', $payout))->toBeFalse();
    expect($admin->can('settings.manage'))->toBeFalse();
    expect($admin->can('pricing.manage'))->toBeFalse();
    expect($admin->can('roles.manage'))->toBeFalse();
    expect($admin->can('updateRevenueShare', $author))->toBeFalse();
    expect($admin->can('delete', $book))->toBeFalse();

    // Support CAN review reports, moderate reviews, hide reported books, reply to support — CANNOT verify payments or approve books/payouts
    expect($support->can('review', $report))->toBeTrue();
    expect($support->can('moderate', $review))->toBeTrue();
    expect($support->can('hideReported', $book))->toBeTrue();
    expect($support->can('support.reply'))->toBeTrue();
    expect($support->can('verify', $payment))->toBeFalse();
    expect($support->can('approve', $book))->toBeFalse();
    expect($support->can('approve', $payout))->toBeFalse();
    expect($support->can('settings.manage'))->toBeFalse();

    // Print Partner sees & updates ONLY assigned print orders — cannot see others' print orders, books, payments, or earnings
    expect($printPartnerA->can('view', $assignedPrintOrder))->toBeTrue();
    expect($printPartnerA->can('updateStatus', $assignedPrintOrder))->toBeTrue();
    expect($printPartnerA->can('view', $otherPrintOrder))->toBeFalse();
    expect($printPartnerA->can('updateStatus', $otherPrintOrder))->toBeFalse();
    expect($printPartnerA->can('viewAny', Book::class))->toBeFalse();
    expect($printPartnerA->can('verify', $payment))->toBeFalse();

    // Super Admin can approve payouts, manage settings/pricing/roles, delete books
    expect($superAdmin->can('approve', $payout))->toBeTrue();
    expect($superAdmin->can('settings.manage'))->toBeTrue();
    expect($superAdmin->can('pricing.manage'))->toBeTrue();
    expect($superAdmin->can('roles.manage'))->toBeTrue();
    expect($superAdmin->can('updateRevenueShare', $author))->toBeTrue();
    expect($superAdmin->can('delete', $book))->toBeTrue();
});

it('enforces exactly one Super Admin account and restricts Filament user/role/device screens to Super Admin', function () {
    $superAdmin = User::role('super-admin')->firstOrFail();

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $roleService = app(RoleManagementService::class);

    // Cannot assign super-admin to a second account
    expect(fn () => $roleService->syncUserRoles($admin, ['super-admin', 'admin'], $superAdmin))
        ->toThrow(ValidationException::class);

    // Cannot strip super-admin from the sole super-admin account
    expect(fn () => $roleService->syncUserRoles($superAdmin, ['admin', 'reader'], $superAdmin))
        ->toThrow(ValidationException::class);

    // Super Admin CAN promote/demote an Admin
    $roleService->syncUserRoles($reader, ['admin', 'reader'], $superAdmin);
    expect($reader->fresh()->hasRole('admin'))->toBeTrue();

    // Filament panel route access checks for Super Admin (2FA enrolled)
    $superAdmin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($superAdmin, 'web')->get('/admin/users')->assertOk();
    $this->actingAs($superAdmin, 'web')->get('/admin/roles')->assertOk();
    $this->actingAs($superAdmin, 'web')->get('/admin/devices')->assertOk();
    $this->actingAs($superAdmin, 'web')->get('/admin/authors')->assertOk();
});

it('allows Admin to access Filament author applications but forbids user, role, and device management', function () {
    $admin = User::factory()->create([
        'status' => 'active',
        'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
    ]);
    $admin->assignRole(['admin', 'reader']);

    $this->actingAs($admin, 'web')->get('/admin/authors')->assertOk();
    $this->actingAs($admin, 'web')->get('/admin/users')->assertForbidden();
    $this->actingAs($admin, 'web')->get('/admin/roles')->assertForbidden();
    $this->actingAs($admin, 'web')->get('/admin/devices')->assertForbidden();
});
