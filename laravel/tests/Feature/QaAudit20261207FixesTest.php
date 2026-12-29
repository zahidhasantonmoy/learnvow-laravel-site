<?php

use App\Filament\Pages\SmsBroadcastPage;
use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource;
use App\Filament\Resources\ReportResource;
use App\Models\Book;
use App\Models\Order;
use App\Models\PrintOrder;
use App\Models\Report;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\BnNumeral;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('M-02: allows super-admin and admin on /admin/sms-broadcast and blocks support and reader (C2-SUP-005)', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $support = User::factory()->create(['status' => 'active']);
    $support->assignRole('support');

    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $this->actingAs($admin)->get('/admin/sms-broadcast')->assertOk();
    $this->actingAs($support)->get('/admin/sms-broadcast')->assertForbidden();
    $this->actingAs($reader)->get('/admin/sms-broadcast')->assertForbidden();

    expect(SmsBroadcastPage::canAccess())->toBeFalse();
});

it('M-03: restricts Direct Hide / Unhide Book action on ReportResource to admin and super-admin (not support)', function (): void {
    $support = User::factory()->create(['status' => 'active']);
    $support->assignRole('support');

    $this->actingAs($support)
        ->get('/admin/reports')
        ->assertOk()
        ->assertDontSee('Direct Hide / Unhide Book');

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get('/admin/reports')
        ->assertOk()
        ->assertSee('Direct Hide / Unhide Book');
});

it('M-04: hides full street address and phone from Print Partner AssignedPrintOrderResource table', function (): void {
    $partner = User::factory()->create(['status' => 'active']);
    $partner->assignRole('print-partner');

    $buyer = User::factory()->create(['status' => 'active']);
    $book = Book::factory()->create(['status' => 'published', 'bd_pod' => true]);
    $order = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'paid']);

    PrintOrder::query()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'user_id' => $buyer->id,
        'type' => 'bd_pod',
        'quantity' => 1,
        'unit_price_poisha' => 30000,
        'total_poisha' => 30000,
        'shipping_name' => 'Secret Buyer Name',
        'shipping_phone' => '01799998888',
        'shipping_city' => 'Dhaka',
        'shipping_address' => 'Secret House 99, Road 12',
        'status' => 'received',
        'assigned_partner_id' => $partner->id,
    ]);

    $this->actingAs($partner);

    // Check table rendered via Livewire/HTTP on /print-partner/assigned-print-orders
    $response = $this->get('/print-partner/assigned-print-orders');
    $response->assertOk()
        ->assertSee('Dhaka')
        ->assertDontSee('Secret House 99')
        ->assertDontSee('01799998888')
        ->assertDontSee('Secret Buyer Name');
});

it('M-08 & M-09: renders Bangla profile and support pages cleanly and avoids 404 footer locale links', function (): void {
    $reader = User::factory()->create(['status' => 'active', 'locale' => 'bn']);
    $reader->assignRole('reader');

    $ticket = SupportTicket::query()->create([
        'user_id' => $reader->id,
        'requester_name' => $reader->name,
        'ticket_number' => 'SUP-TEST-001',
        'subject' => 'Test Subject',
        'status' => 'replied',
    ]);
    SupportMessage::query()->create([
        'support_ticket_id' => $ticket->id,
        'user_id' => $reader->id,
        'sender_role' => 'support',
        'body' => 'Reply body',
    ]);

    $this->actingAs($reader)
        ->withSession(['locale' => 'bn'])
        ->get('/account/profile')
        ->assertOk()
        ->assertDontSee('/bn/account/profile')
        ->assertDontSee('Save Profile')
        ->assertDontSee('Delete My Account')
        ->assertDontSee('Phone (Read-only)');

    $this->actingAs($reader)
        ->withSession(['locale' => 'bn'])
        ->get('/support')
        ->assertOk()
        ->assertDontSee('Add a follow-up message...')
        ->assertDontSee('>Reply<', false);
});

it('M-13: localizes password reset user error and uses Bengali year in /bn footer', function (): void {
    app()->setLocale('bn');
    expect(__('passwords.user'))->not->toContain("We can't find a user");

    $bnYear = BnNumeral::convert((string) now()->year);
    $this->get('/bn')
        ->assertOk()
        ->assertSee($bnYear);
});

it('M-14: eager loads reportable on ReportResource table query', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');
    $book = Book::factory()->create(['status' => 'published']);
    Report::query()->create([
        'reporter_id' => $admin->id,
        'reportable_type' => Book::class,
        'reportable_id' => $book->id,
        'reason' => 'copyright',
        'details' => 'Test report',
        'status' => 'open',
        'sla_due_at' => now()->addHours(48),
    ]);

    $this->actingAs($admin)
        ->get('/admin/reports')
        ->assertOk();

    // Verify ReportResource query includes reportable eager load
    $src = file_get_contents(app_path('Filament/Resources/ReportResource.php'));
    expect($src)->toContain("with('reportable')");
});
