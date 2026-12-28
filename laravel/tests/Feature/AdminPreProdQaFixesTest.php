<?php

use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\PrintOrderResource;
use App\Models\Author;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PrintOrder;
use App\Models\Review;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\BnNumeral;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('ADM-SEC-1: masks author bKash payout number for Admin while keeping it visible for Super Admin', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $superAdmin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->firstOrFail();

    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create([
        'user_id' => $authorUser->id,
        'status' => 'approved',
        'bkash_number' => '01700000003',
        'bank_account_number' => null,
        'nid_number' => null,
    ]);

    $this->actingAs($admin, 'web')
        ->get("/admin/authors/{$author->id}")
        ->assertOk()
        ->assertSee('••••0003')
        ->assertDontSee('01700000003')
        ->assertSee('Not submitted');

    $this->flushSession();
    $this->actingAs($superAdmin, 'web')
        ->get("/admin/authors/{$author->id}")
        ->assertOk()
        ->assertSee('01700000003');
});

it('ADM-BUG-1: rejects percentage coupons above 100% while allowing 100% and fixed_poisha values above 100', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $this->actingAs($admin, 'web');

    Livewire::test(CreateCoupon::class)
        ->fillForm([
            'code' => 'OVER100',
            'type' => 'percent',
            'value' => 101,
            'min_order_poisha' => 0,
            'per_user_limit' => 1,
        ])
        ->call('create')
        ->assertHasFormErrors(['value']);

    Livewire::test(CreateCoupon::class)
        ->fillForm([
            'code' => 'EXACT100',
            'type' => 'percent',
            'value' => 100,
            'min_order_poisha' => 0,
            'per_user_limit' => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateCoupon::class)
        ->fillForm([
            'code' => 'FIXED150',
            'type' => 'fixed_poisha',
            'value' => 15000,
            'min_order_poisha' => 0,
            'per_user_limit' => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('ADM-BUG-3: preserves soft-deleted book titles on PrintOrder, AuthorPromotion, and Review relations', function (): void {
    $author = Author::factory()->create(['status' => 'approved']);
    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'title' => 'Archived Classic',
        'status' => 'published',
    ]);

    $order = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'cod_confirmed']);
    $printOrder = PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'pending',
        'quantity' => 1,
        'unit_price_poisha' => 20000,
        'shipping_poisha' => 6000,
        'total_poisha' => 26000,
    ]);

    $promotion = AuthorPromotion::query()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'type' => 'discount',
        'discount_percent' => 20,
        'starts_at' => now(),
        'ends_at' => now()->addDays(3),
        'status' => 'cancelled',
    ]);

    $review = Review::query()->create([
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'rating' => 5,
        'body' => 'Great book',
        'status' => 'published',
    ]);

    $book->delete();

    expect($printOrder->fresh()->book?->title)->toBe('Archived Classic')
        ->and($promotion->fresh()->book?->title)->toBe('Archived Classic')
        ->and($review->fresh()->book?->title)->toBe('Archived Classic');
});

it('ADM-BUG-4, 5, 6 & GUEST-NUM-1: formats cod_confirmed, dashboard KPIs, Bengali badges, FAQ plural, and home free_books_sub digits', function (): void {
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole('admin');

    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');

    $order = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'cod_confirmed']);
    Payment::query()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'method' => 'manual',
        'provider' => 'bkash',
        'amount_poisha' => 10000,
        'trx_id' => 'QABADGE01',
        'status' => 'submitted',
    ]);
    $book = Book::factory()->create(['status' => 'published']);
    PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'payment_method' => 'cod',
        'status' => 'pending',
        'quantity' => 1,
        'unit_price_poisha' => 10000,
        'shipping_poisha' => 6000,
        'total_poisha' => 16000,
    ]);
    SupportTicket::query()->create([
        'ticket_number' => 'SUP-QA-REPLIED',
        'user_id' => $buyer->id,
        'requester_name' => $buyer->name,
        'requester_email' => $buyer->email,
        'subject' => 'Test replied ticket',
        'status' => 'replied',
    ]);

    $this->actingAs($admin, 'web')
        ->get('/admin/orders')
        ->assertOk()
        ->assertSee('COD Confirmed');

    $this->actingAs($admin, 'web')
        ->get('/admin')
        ->assertOk()
        ->assertSee('1 payments');

    app()->setLocale('bn');
    expect(PaymentResource::getNavigationBadge())->toBe(BnNumeral::convert(1))
        ->and(PrintOrderResource::getNavigationBadge())->toBe(BnNumeral::convert(1))
        ->and(__('support.faqs.plural'))->toBe('সচরাচর প্রশ্ন');

    app()->setLocale('en');
    expect(__('support.faqs.plural'))->toBe('FAQs');

    $home = $this->withCookie('learnvow_bn_digits', '1')->get('/en');
    $home->assertOk()->assertSee('৳০');
});
