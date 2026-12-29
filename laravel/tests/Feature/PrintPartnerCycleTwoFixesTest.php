<?php

use App\Filament\PrintPartner\Pages\PartnerProfilePage;
use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource\Pages\ViewAssignedPrintOrder;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PrintOrder;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Services\PrintService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('print-partner'));
});

function c2PpUser(string $role, array $overrides = []): User
{
    $user = User::factory()->create(array_merge(['status' => 'active'], $overrides));
    $user->syncRoles($role === 'reader' ? ['reader'] : ['reader', $role]);

    return $user;
}

it('C2-PP-001: settles parent COD Order/Payment and credits author royalty exactly once on delivered', function (): void {
    $authorUser = c2PpUser('author');
    $author = Author::factory()->create([
        'user_id' => $authorUser->id,
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'is_free' => false,
        'bd_pod' => true,
        'price_bdt' => 15000,
        'page_count' => 180,
    ]);

    $buyer = c2PpUser('reader');
    $admin = c2PpUser('admin');
    $partner = c2PpUser('print-partner');

    $printOrder = app(PrintService::class)->createBdPodOrder($buyer, $book, [
        'quantity' => 1,
        'shipping_name' => 'Rahim Uddin',
        'shipping_phone' => '01711223344',
        'shipping_address' => 'House 12, Road 4, Dhanmondi',
        'shipping_city' => 'Dhaka',
        'payment_method' => 'cod',
    ]);

    $order = $printOrder->order()->firstOrFail();
    $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
    expect($order->status)->toBe('cod_confirmed')
        ->and($payment->status)->toBe('pending')
        ->and(AuthorEarning::query()->where('author_id', $author->id)->count())->toBe(0);

    $ops = app(AdminOperationsService::class);
    $assigned = $ops->assignPrintPartner($printOrder, $admin, $partner->id);
    $printing = $ops->updatePrintOrderStatus($assigned, $partner, 'printing');
    $ready = $ops->updatePrintOrderStatus($printing, $partner, 'ready');
    $shipped = $ops->updatePrintOrderStatus($ready, $partner, 'shipped', 'SF-COD-101', 'Steadfast');
    $delivered = $ops->updatePrintOrderStatus($shipped, $partner, 'delivered');

    expect($delivered->status)->toBe('delivered')
        ->and($order->fresh()->status)->toBe('paid')
        ->and($order->fresh()->paid_at)->not->toBeNull()
        ->and($payment->fresh()->status)->toBe('verified')
        ->and(AuthorEarning::query()->where('author_id', $author->id)->count())->toBe(1)
        ->and((int) AuthorEarning::query()->where('author_id', $author->id)->value('net_poisha'))->toBe((int) $printOrder->author_share_poisha)
        ->and(AuditLog::query()->where('action', 'print_order.cod_settled_on_delivery')->where('subject_id', $order->id)->exists())->toBeTrue();

    // Re-running delivered transition MUST NOT double-credit royalty!
    $ops->updatePrintOrderStatus($delivered->fresh(), $partner, 'delivered');
    expect(AuthorEarning::query()->where('author_id', $author->id)->count())->toBe(1);
});

it('C2-PP-002 & C2-PP-006: shows COD collection amount and packing slip on ViewAssignedPrintOrder without exposing margin shares', function (): void {
    $partner = c2PpUser('print-partner');
    $buyer = c2PpUser('reader');
    $author = Author::factory()->create(['status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published', 'bd_pod' => true]);

    $order = Order::query()->create([
        'order_number' => 'LV-COD-VIEW-1',
        'user_id' => $buyer->id,
        'type' => 'print',
        'subtotal_poisha' => 30000,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 36000,
        'currency' => 'BDT',
        'status' => 'cod_confirmed',
    ]);
    $po = PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'received',
        'assigned_partner_id' => $partner->id,
        'quantity' => 1,
        'unit_price_poisha' => 30000,
        'shipping_poisha' => 6000,
        'total_poisha' => 36000,
        'partner_cost_poisha' => 12000,
        'author_share_poisha' => 14400,
        'platform_share_poisha' => 3600,
        'shipping_name' => 'Karim',
        'shipping_phone' => '01755667788',
        'shipping_address' => 'Mirpur 10',
        'shipping_city' => 'Dhaka',
    ]);

    $this->actingAs($partner, 'web');

    Livewire::test(ViewAssignedPrintOrder::class, ['record' => $po->getKey()])
        ->assertSee('COD Amount to Collect')
        ->assertSee('360')
        ->assertSee('Print Packing Slip')
        ->assertDontSee('144')
        ->assertDontSee('author_share_poisha');
});

it('C2-PP-003: charges Dhaka shipping (৳60) for Bengali city name ঢাকা and ৳110 outside Dhaka', function (): void {
    $book = Book::factory()->create(['status' => 'published', 'bd_pod' => true, 'price_bdt' => 15000, 'page_count' => 180]);
    $print = app(PrintService::class);

    $enDhaka = $print->calculateBdPodBreakdown($book, 1, 'Dhaka');
    $bnDhaka = $print->calculateBdPodBreakdown($book, 1, 'ঢাকা');
    $bnChattogram = $print->calculateBdPodBreakdown($book, 1, 'চট্টগ্রাম');

    expect($bnDhaka['shipping_poisha'])->toBe(PrintService::SHIPPING_DHAKA_POISHA)
        ->and($bnDhaka['shipping_poisha'])->toBe($enDhaka['shipping_poisha'])
        ->and($bnChattogram['shipping_poisha'])->toBe(PrintService::SHIPPING_OUTSIDE_POISHA);
});

it('C2-PP-004: requires courier and tracking_number when transitioning to shipped', function (): void {
    $partner = c2PpUser('print-partner');
    $buyer = c2PpUser('reader');
    $author = Author::factory()->create(['status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published', 'bd_pod' => true]);
    $order = Order::query()->create([
        'order_number' => 'LV-SHIP-REQ-1',
        'user_id' => $buyer->id,
        'type' => 'print',
        'subtotal_poisha' => 30000,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 36000,
        'currency' => 'BDT',
        'status' => 'cod_confirmed',
    ]);
    $po = PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'ready',
        'assigned_partner_id' => $partner->id,
        'quantity' => 1,
        'unit_price_poisha' => 30000,
        'shipping_poisha' => 6000,
        'total_poisha' => 36000,
        'partner_cost_poisha' => 12000,
    ]);

    expect(fn () => app(AdminOperationsService::class)->updatePrintOrderStatus($po, $partner, 'shipped', '', ''))
        ->toThrow(ValidationException::class);

    $this->actingAs($partner, 'web');

    Livewire::test(ViewAssignedPrintOrder::class, ['record' => $po->getKey()])
        ->set('status', 'shipped')
        ->set('courier', '')
        ->set('tracking_number', '')
        ->call('savePipeline')
        ->assertHasErrors(['courier', 'tracking_number']);
});

it('C2-PP-005: scopes PartnerProfilePage KPIs to bd_pod and validates normalized unique phone', function (): void {
    $partner = c2PpUser('print-partner', ['phone' => '+8801710000001']);
    c2PpUser('reader', ['phone' => '+8801810000002']);

    $author = Author::factory()->create(['status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published']);
    $order = Order::query()->create([
        'order_number' => 'LV-PP-KPI-1',
        'user_id' => $partner->id,
        'type' => 'print',
        'subtotal_poisha' => 30000,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 30000,
        'currency' => 'BDT',
        'status' => 'paid',
    ]);

    // 1 bd_pod delivered + 1 print_pdf delivered (latter must NOT be counted)
    PrintOrder::query()->create([
        'order_id' => $order->id, 'user_id' => $partner->id, 'book_id' => $book->id,
        'type' => 'bd_pod', 'payment_method' => 'cod', 'status' => 'delivered',
        'assigned_partner_id' => $partner->id, 'quantity' => 1,
        'unit_price_poisha' => 20000, 'shipping_poisha' => 6000, 'total_poisha' => 26000, 'partner_cost_poisha' => 12000,
    ]);
    PrintOrder::query()->create([
        'order_id' => $order->id, 'user_id' => $partner->id, 'book_id' => $book->id,
        'type' => 'print_pdf', 'payment_method' => 'manual', 'status' => 'delivered',
        'assigned_partner_id' => $partner->id, 'quantity' => 1,
        'unit_price_poisha' => 15000, 'shipping_poisha' => 0, 'total_poisha' => 15000, 'partner_cost_poisha' => 9999,
    ]);

    $this->actingAs($partner, 'web');

    Livewire::test(PartnerProfilePage::class)
        ->assertSet('completedCount', 1)
        ->assertSet('totalSettlementPoisha', 12000)
        // Duplicate phone (different formatting -> normalizes to same E.164!) fails validation cleanly, no SQL 500
        ->set('phone', '01810000002')
        ->call('save')
        ->assertHasErrors(['phone']);
});

it('C2-PP-006 & C2-PP-007: shows real role on Switch Account, enables optional 2FA, and hides internal margins on GET /api/v1/print-orders', function (): void {
    $support = c2PpUser('support');
    $this->actingAs($support, 'web')
        ->get('/print-partner/login')
        ->assertStatus(403)
        ->assertSee('Support');

    // Optional 2FA enabled on Print Partner panel (does not force enrollment)
    $partner = c2PpUser('print-partner');
    $partner->saveAppAuthenticationSecret(null);
    $this->actingAs($partner, 'web')
        ->get('/print-partner/assigned-print-orders')
        ->assertOk();
    $this->actingAs($partner, 'web')
        ->get('/print-partner/security-profile')
        ->assertOk();

    // Reader GET /api/v1/print-orders strips internal margin fields
    $buyer = c2PpUser('reader');
    $author = Author::factory()->create(['status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published', 'bd_pod' => true]);
    $order = Order::query()->create([
        'order_number' => 'LV-MARGIN-1',
        'user_id' => $buyer->id,
        'type' => 'print',
        'subtotal_poisha' => 30000,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 36000,
        'currency' => 'BDT',
        'status' => 'cod_confirmed',
    ]);
    PrintOrder::query()->create([
        'order_id' => $order->id, 'user_id' => $buyer->id, 'book_id' => $book->id,
        'type' => 'bd_pod', 'payment_method' => 'cod', 'status' => 'pending',
        'quantity' => 1, 'unit_price_poisha' => 30000, 'shipping_poisha' => 6000, 'total_poisha' => 36000,
        'partner_cost_poisha' => 12000, 'author_share_poisha' => 14400, 'platform_share_poisha' => 3600,
    ]);

    Sanctum::actingAs($buyer);
    $res = $this->getJson('/api/v1/print-orders')
        ->assertOk()
        ->assertJsonMissingPath('data.0.partner_cost_poisha')
        ->assertJsonMissingPath('data.0.author_share_poisha')
        ->assertJsonMissingPath('data.0.platform_share_poisha');

    expect($res->json('data.0.total_poisha'))->toBe(36000);
});
