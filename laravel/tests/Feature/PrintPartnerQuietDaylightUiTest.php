<?php

use App\Filament\PrintPartner\Pages\PartnerProfilePage;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\Order;
use App\Models\PrintOrder;
use App\Models\User;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('renders all 5 Print Partner screens in Quiet Daylight across EN and BN with strict privacy and isolation', function (): void {
    $partner = User::factory()->create([
        'name' => 'Dhaka Offset Press',
        'email' => 'partner-qd@learnvow.test',
        'locale' => 'en',
        'status' => 'active',
    ]);
    $partner->assignRole('print-partner');

    $otherPartner = User::factory()->create([
        'name' => 'Chattogram Press',
        'email' => 'partner2-qd@learnvow.test',
        'locale' => 'en',
        'status' => 'active',
    ]);
    $otherPartner->assignRole('print-partner');

    $buyer = User::factory()->create(['status' => 'active']);
    $authorUser = User::factory()->create(['status' => 'active']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'title' => 'Quiet Daylight Pod Book', 'status' => 'published']);

    $order1 = Order::factory()->create(['user_id' => $buyer->id, 'order_number' => 'POD-LV-1001', 'status' => 'paid']);
    $assignedOrder = PrintOrder::factory()->create([
        'order_id' => $order1->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'status' => 'printing',
        'assigned_partner_id' => $partner->id,
        'quantity' => 2,
        'partner_cost_poisha' => 35000,
        'shipping_name' => 'Rahim Uddin',
        'shipping_city' => 'Dhaka Metro',
        'shipping_address' => '42 Secret Street, Dhanmondi',
        'shipping_phone' => '01799887766',
    ]);

    $order2 = Order::factory()->create(['user_id' => $buyer->id, 'order_number' => 'POD-LV-1002', 'status' => 'paid']);
    $otherOrder = PrintOrder::factory()->create([
        'order_id' => $order2->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'status' => 'received',
        'assigned_partner_id' => $otherPartner->id,
    ]);

    // LV-113: Unauthenticated login screen hides role pill
    $this->get('/print-partner/login')
        ->assertOk()
        ->assertSee('#0F5C73', false)
        ->assertSee('#F6F8FA', false)
        ->assertDontSee('class="lv-role-pill', false);

    // LV-077: Queue list hides buyer street & phone
    $this->actingAs($partner)
        ->get('/print-partner/assigned-print-orders')
        ->assertOk()
        ->assertHeader('Content-Language', 'en')
        ->assertSee('POD-LV-1001')
        ->assertSee('Dhaka Metro')
        ->assertDontSee('42 Secret Street, Dhanmondi')
        ->assertDontSee('01799887766')
        ->assertDontSee('print_partner.');

    // LV-078: Dedicated Order Detail shows dispatch label ONLY for assigned partner
    $this->actingAs($partner)
        ->get('/print-partner/assigned-print-orders/'.$assignedOrder->id)
        ->assertOk()
        ->assertSee('POD-LV-1001')
        ->assertSee('42 Secret Street, Dhanmondi')
        ->assertSee('01799887766')
        ->assertDontSee('print_partner.');

    // LV-078: Unassigned order returns 404
    $this->actingAs($partner)
        ->get('/print-partner/assigned-print-orders/'.$otherOrder->id)
        ->assertNotFound();

    // LV-079 & LV-080 in EN
    $this->actingAs($partner)
        ->get('/print-partner/history')
        ->assertOk()
        ->assertDontSee('print_partner.');

    $this->actingAs($partner)
        ->get('/print-partner/profile')
        ->assertOk()
        ->assertSee('Update Password')
        ->assertDontSee('print_partner.');

    // Switch to Bangla via POST /locale and verify all authenticated screens
    $this->actingAs($partner)
        ->post('/locale', ['locale' => 'bn', 'redirect' => '/print-partner/profile'])
        ->assertRedirect('/print-partner/profile');

    foreach ([
        '/print-partner/assigned-print-orders',
        '/print-partner/assigned-print-orders/'.$assignedOrder->id,
        '/print-partner/history',
        '/print-partner/profile',
    ] as $uri) {
        $this->actingAs($partner->fresh())
            ->get($uri)
            ->assertOk()
            ->assertHeader('Content-Language', 'bn')
            ->assertSee('প্রিন্ট পার্টনার')
            ->assertDontSee('print_partner.');
    }
});

it('updates Print Partner password with current-password verification and audit logging on LV-080', function (): void {
    $partner = User::factory()->create([
        'email' => 'partner-pwd@learnvow.test',
        'password' => Hash::make('OldPass@2026!'),
        'status' => 'active',
    ]);
    $partner->assignRole('print-partner');

    $this->actingAs($partner);

    Livewire::test(PartnerProfilePage::class)
        ->set('current_password', 'WrongPass@2026!')
        ->set('new_password', 'NewPass@2026!')
        ->set('new_password_confirmation', 'NewPass@2026!')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    Livewire::test(PartnerProfilePage::class)
        ->set('current_password', 'OldPass@2026!')
        ->set('new_password', 'NewPass@2026!')
        ->set('new_password_confirmation', 'NewPass@2026!')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('NewPass@2026!', (string) $partner->fresh()->password))->toBeTrue();
    expect(AuditLog::query()->where('action', 'print_partner.password_updated')->where('actor_id', $partner->id)->exists())->toBeTrue();
});
