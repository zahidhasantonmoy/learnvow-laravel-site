<?php

use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource\Pages\ViewAssignedPrintOrder;
use App\Models\Author;
use App\Models\Book;
use App\Models\Order;
use App\Models\PrintOrder;
use App\Models\User;
use App\Support\BnNumeral;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function createPreProdPrintPartner(string $email = 'partner-qa@learnvow.test', string $locale = 'en'): User
{
    $partner = User::factory()->create([
        'name' => 'QA Press Partner',
        'email' => $email,
        'locale' => $locale,
        'status' => 'active',
    ]);
    $partner->syncRoles(['print-partner']);

    return $partner;
}

it('PP-BUG-1 & PP-BUG-2: uses portal-neutral locale tooltips, localized panel brand name, and Bengali 403 footer year', function (): void {
    expect(__('admin.locale.switch_to_en', [], 'en'))->toBe('Switch language to English')
        ->and(__('admin.locale.switch_to_bn', [], 'en'))->toBe('Switch language to Bangla')
        ->and(__('admin.locale.switch_to_en', [], 'bn'))->not->toContain('অ্যাডমিন')
        ->and(__('admin.locale.switch_to_bn', [], 'bn'))->not->toContain('অ্যাডমিন');

    $partnerBn = createPreProdPrintPartner('partner-bn@learnvow.test', 'bn');
    $expectedYearBn = BnNumeral::convert((int) date('Y'), true);

    $this->actingAs($partnerBn, 'web')
        ->withSession(['locale' => 'bn'])
        ->get('/print-partner/assigned-print-orders')
        ->assertOk()
        ->assertSee('LearnVow প্রিন্ট পার্টনার')
        ->assertSee('পোর্টালের ভাষা ইংরেজিতে পরিবর্তন করুন')
        ->assertDontSee('অ্যাডমিন প্যানেলের ভাষা');

    $this->actingAs($partnerBn, 'web')
        ->withSession(['locale' => 'bn'])
        ->get('/admin')
        ->assertForbidden()
        ->assertSee('&copy; '.$expectedYearBn.' LearnVow · শেখার অঙ্গীকার', false);
});

it('PP-BUG-3: renders natural EN and BN empty state headings on assigned queue and completed history', function (): void {
    $partnerEn = createPreProdPrintPartner('partner-empty-en@learnvow.test', 'en');
    $this->actingAs($partnerEn, 'web')
        ->withSession(['locale' => 'en'])
        ->get('/print-partner/assigned-print-orders')
        ->assertOk()
        ->assertSee('No assigned print orders yet');

    $this->actingAs($partnerEn, 'web')
        ->withSession(['locale' => 'en'])
        ->get('/print-partner/history')
        ->assertOk()
        ->assertSee('No completed print orders yet');

    $partnerBn = createPreProdPrintPartner('partner-empty-bn@learnvow.test', 'bn');
    $this->actingAs($partnerBn, 'web')
        ->withSession(['locale' => 'bn'])
        ->get('/print-partner/assigned-print-orders')
        ->assertOk()
        ->assertSee('কোনো অ্যাসাইনড প্রিন্ট অর্ডার নেই');

    $this->actingAs($partnerBn, 'web')
        ->withSession(['locale' => 'bn'])
        ->get('/print-partner/history')
        ->assertOk()
        ->assertSee('এখনো কোনো সম্পন্ন প্রিন্ট অর্ডার নেই');
});

it('QA-COV-1: enforces detail view scoping, forward-only status pipeline, and completed history settlement math', function (): void {
    $partner = createPreProdPrintPartner('partner-pipe@learnvow.test', 'en');
    $otherPartner = createPreProdPrintPartner('other-pipe@learnvow.test', 'en');

    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'title' => 'QA Pipeline Book', 'status' => 'published', 'bd_pod' => true]);

    $order = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'paid', 'order_number' => 'LV-PIPE-001']);
    $printOrder = PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'received',
        'assigned_partner_id' => $partner->id,
        'quantity' => 3,
        'unit_price_poisha' => 30000,
        'shipping_poisha' => 6000,
        'total_poisha' => 96000,
        'partner_cost_poisha' => 36000,
        'shipping_name' => 'Test Buyer',
        'shipping_phone' => '01711111111',
        'shipping_address' => 'House 12, Road 4, Dhanmondi',
        'shipping_city' => 'Dhaka',
    ]);

    $this->actingAs($otherPartner, 'web')
        ->get('/print-partner/assigned-print-orders/'.$printOrder->id)
        ->assertNotFound();

    $this->actingAs($partner, 'web')
        ->get('/print-partner/assigned-print-orders/'.$printOrder->id)
        ->assertOk()
        ->assertSee('LV-PIPE-001')
        ->assertSee('QA Pipeline Book')
        ->assertSee('Dhaka');

    $this->actingAs($partner, 'web');
    Livewire::test(ViewAssignedPrintOrder::class, ['record' => $printOrder->id])
        ->set('status', 'printing')
        ->set('courier', 'Steadfast')
        ->set('tracking_number', 'SF-QA-101')
        ->call('savePipeline')
        ->assertHasNoErrors();

    expect($printOrder->fresh()->status)->toBe('printing')
        ->and($printOrder->fresh()->courier)->toBe('Steadfast');

    Livewire::test(ViewAssignedPrintOrder::class, ['record' => $printOrder->id])
        ->set('status', 'received')
        ->call('savePipeline')
        ->assertHasErrors(['status']);

    Livewire::test(ViewAssignedPrintOrder::class, ['record' => $printOrder->id])
        ->set('status', 'ready')
        ->call('savePipeline')
        ->assertHasNoErrors()
        ->set('status', 'shipped')
        ->call('savePipeline')
        ->assertHasNoErrors()
        ->set('status', 'delivered')
        ->call('savePipeline')
        ->assertHasNoErrors();

    expect($printOrder->fresh()->status)->toBe('delivered');

    $this->actingAs($partner, 'web')
        ->get('/print-partner/history')
        ->assertOk()
        ->assertSee('LV-PIPE-001')
        ->assertSee('৳360.00');
});
