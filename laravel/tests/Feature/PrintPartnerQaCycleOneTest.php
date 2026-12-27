<?php

use App\Filament\AvatarProviders\DeterministicInitialsAvatarProvider;
use App\Models\Author;
use App\Models\Book;
use App\Models\Order;
use App\Models\PrintOrder;
use App\Models\User;
use App\Services\AdminOperationsService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function createQaPrintPartner(array $overrides = []): User
{
    $partner = User::factory()->create(array_merge([
        'name' => 'Print Partner User',
        'email' => 'print@learnvow.test',
        'status' => 'active',
    ], $overrides));
    $partner->syncRoles(['print-partner']);

    return $partner;
}

it('PARTNER-001, PARTNER-004, PARTNER-005: serves /print-partner/history and /print-partner/profile, shows partner email in user menu, and renders EN/BN locale toggle', function (): void {
    $partner = createQaPrintPartner();
    $otherPartner = createQaPrintPartner(['email' => 'other-press@learnvow.test']);

    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published', 'bd_pod' => true]);

    $ownOrder = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'paid', 'order_number' => 'LV-OWN-001']);
    PrintOrder::query()->create([
        'order_id' => $ownOrder->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'delivered',
        'assigned_partner_id' => $partner->id,
        'quantity' => 2,
        'unit_price_poisha' => 25000,
        'shipping_poisha' => 6000,
        'total_poisha' => 56000,
        'partner_cost_poisha' => 24000,
        'delivered_at' => now(),
    ]);

    $otherOrder = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'paid', 'order_number' => 'LV-OTHER-999']);
    PrintOrder::query()->create([
        'order_id' => $otherOrder->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'delivered',
        'assigned_partner_id' => $otherPartner->id,
        'quantity' => 1,
        'unit_price_poisha' => 25000,
        'shipping_poisha' => 6000,
        'total_poisha' => 31000,
        'partner_cost_poisha' => 12000,
        'delivered_at' => now(),
    ]);

    // History page shows ONLY own completed job + settlement, hides other partner's job, shows email & BN toggle
    $this->actingAs($partner, 'web')
        ->get('/print-partner/history')
        ->assertOk()
        ->assertSee('LV-OWN-001')
        ->assertSee('৳240.00')
        ->assertDontSee('LV-OTHER-999')
        ->assertSee('print@learnvow.test')
        ->assertSee('বাংলা');

    // Profile page shows partner email & settlement summary
    $this->actingAs($partner, 'web')
        ->get('/print-partner/profile')
        ->assertOk()
        ->assertSee('print@learnvow.test')
        ->assertSee('Completed Deliveries')
        ->assertSee('৳240.00');
});

it('PARTNER-002 & PARTNER-003: shows Switch Account confirmation on GET /print-partner/login without logging out active user, and signs out only on POST switch-account', function (): void {
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->syncRoles(['reader', 'author']);

    // Visiting GET /print-partner/login while signed in as Author preserves session and renders Switch Account confirmation
    $this->actingAs($authorUser, 'web')
        ->get('/print-partner/login')
        ->assertForbidden()
        ->assertSee('Signed in as a different role')
        ->assertSee('Sign Out & Go to Print Partner Login');

    expect(auth()->check())->toBeTrue();

    // Explicit POST /print-partner/switch-account cleanly signs out and redirects to login form
    $this->actingAs($authorUser, 'web')
        ->post('/print-partner/switch-account')
        ->assertRedirect('/print-partner/login');

    expect(auth()->check())->toBeFalse();

    // Print partner visiting /admin or /author/dashboard gets branded 403 with Print Partner Portal link
    $partner = createQaPrintPartner();
    $this->actingAs($partner, 'web')
        ->get('/author/dashboard')
        ->assertForbidden()
        ->assertSee('LearnVow')
        ->assertSee('ERROR 403')
        ->assertSee('Print Partner Portal');
});

it('PARTNER-006: generates deterministic avatar initials from saved user name', function (): void {
    $partner = createQaPrintPartner(['name' => 'Print Partner User']);
    $provider = new DeterministicInitialsAvatarProvider;

    $first = $provider->get($partner);
    $second = $provider->get($partner->fresh());

    expect($first)->toBe($second);
    $decodedSvg = base64_decode(str_replace('data:image/svg+xml;base64,', '', $first));
    expect($decodedSvg)->toContain('>PU<');
});

it('PARTNER-007: supports ready status in PrintOrder pipeline and enforces forward-only transitions for Print Partner', function (): void {
    $partner = createQaPrintPartner();
    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published', 'bd_pod' => true]);
    $order = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'paid']);

    $po = PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'received',
        'assigned_partner_id' => $partner->id,
        'quantity' => 1,
        'unit_price_poisha' => 20000,
        'shipping_poisha' => 5000,
        'total_poisha' => 25000,
        'partner_cost_poisha' => 10000,
    ]);

    $ops = app(AdminOperationsService::class);

    // Skipping directly from received -> delivered is BLOCKED
    expect(fn () => $ops->updatePrintOrderStatus($po, $partner, 'delivered'))
        ->toThrow(ValidationException::class);

    // Forward flow: received -> printing -> ready -> delivered succeeds
    $po = $ops->updatePrintOrderStatus($po, $partner, 'printing', null, null, 'Printing started');
    expect($po->status)->toBe('printing');

    $po = $ops->updatePrintOrderStatus($po, $partner, 'ready', null, null, 'Bound and ready');
    expect($po->status)->toBe('ready');

    // Backward transition ready -> printing is BLOCKED
    expect(fn () => $ops->updatePrintOrderStatus($po, $partner, 'printing'))
        ->toThrow(ValidationException::class);

    $po = $ops->updatePrintOrderStatus($po, $partner, 'delivered', 'LOCAL-1', 'Press Courier', 'Handed over');
    expect($po->status)->toBe('delivered')
        ->and($po->delivered_at)->not->toBeNull();
});
