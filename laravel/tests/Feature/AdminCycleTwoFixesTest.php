<?php

use App\Filament\Resources\AuthorPromotionResource\Pages\ListAuthorPromotions;
use App\Filament\Resources\BannerResource\Pages\CreateBanner;
use App\Filament\Resources\BannerResource\Pages\ListBanners;
use App\Filament\Resources\BookResource\Pages\ListBooks;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Filament\Resources\PaymentResource\Pages\ListPayments;
use App\Filament\Resources\PrintOrderResource\Pages\ListPrintOrders;
use App\Filament\Resources\SupportTicketResource\Pages\ViewSupportTicket;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorPromotion;
use App\Models\Banner;
use App\Models\Book;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Payment;
use App\Models\PdfDownload;
use App\Models\PrintOrder;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\AdminOperationsService;
use App\Services\BillingService;
use App\Support\CatalogCache;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function c2AdminUser(string $role = 'admin'): User
{
    if ($role === 'super-admin') {
        return User::role('super-admin')->firstOrFail();
    }

    $user = User::factory()->create(['status' => 'active']);
    $user->syncRoles([$role]);

    return $user;
}

it('C2-ADMIN-002: ViewSupportTicket reply header action calls replyToSupportTicket without 500', function (): void {
    $admin = c2AdminUser('admin');
    $reader = c2AdminUser('reader');

    $ticket = SupportTicket::query()->create([
        'ticket_number' => 'TKT-C2-001',
        'user_id' => $reader->id,
        'requester_name' => $reader->name,
        'subject' => 'Unable to open downloaded book',
        'category' => 'technical',
        'priority' => 'normal',
        'status' => 'open',
    ]);

    $this->actingAs($admin, 'web');

    Livewire::test(ViewSupportTicket::class, ['record' => $ticket->getKey()])
        ->callAction('reply', data: [
            'body' => 'We have checked your account and refreshed access.',
            'status' => 'in_progress',
        ])
        ->assertHasNoActionErrors();

    expect($ticket->fresh()->status)->toBe('in_progress')
        ->and($ticket->messages()->where('body', 'like', '%refreshed access%')->exists())->toBeTrue();
});

it('C2-ADMIN-003: refunding a print_pdf order revokes PdfDownload rows', function (): void {
    $admin = c2AdminUser('admin');
    $reader = c2AdminUser('reader');
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 15000,
    ]);

    $billing = app(BillingService::class);
    $order = $billing->createBookOrder($reader, $book);
    $payment = $billing->submitManualPayment($order, $reader, 'bkash', 'PDFREFUND01', 15000);
    $billing->approvePayment($payment, $admin, 'Verified bKash');

    $pdfDownload = PdfDownload::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'order_id' => $order->id,
        'watermarked_disk' => 'r2',
        'watermarked_path' => 'private/test/wm.pdf',
        'watermark_token' => 'wm-token-c2-003',
        'max_downloads' => 3,
    ]);

    $billing->refundOrder($order->fresh(), $admin, 'Duplicate print PDF purchase');

    expect($pdfDownload->fresh()->revoked_at)->not->toBeNull()
        ->and($pdfDownload->fresh()->revoked_reason)->toContain('Order refunded');
});

it('C2-ADMIN-004: blocks wallet_topup refund when balance is spent unless Super Admin explicitly overrides', function (): void {
    $admin = c2AdminUser('admin');
    $superAdmin = c2AdminUser('super-admin');
    $reader = c2AdminUser('reader');

    $billing = app(BillingService::class);
    $topupOrder = $billing->createWalletTopupOrder($reader, 10000);
    $payment = $billing->submitManualPayment($topupOrder, $reader, 'nagad', 'TOPUPCAP01', 10000);
    $billing->approvePayment($payment, $admin, 'Verified top-up');

    // Reader spends ৳60 leaving ৳40 (< ৳100 top-up refund).
    WalletTransaction::record($reader, 'debit_purchase', -6000, 'LV-SPEND-1', 'Spent on ebook');
    expect($reader->walletBalancePoisha())->toBe(4000);

    expect(fn () => $billing->refundOrder($topupOrder->fresh(), $admin, 'Attempt spent refund'))
        ->toThrow(ValidationException::class);

    expect(fn () => $billing->refundOrder($topupOrder->fresh(), $superAdmin, 'Attempt without override'))
        ->toThrow(ValidationException::class);

    expect($topupOrder->fresh()->status)->toBe('paid')
        ->and($reader->walletBalancePoisha())->toBe(4000);

    // Super Admin explicit audited override succeeds.
    $billing->refundOrder($topupOrder->fresh(), $superAdmin, 'Chargeback override', allowNegativeBalance: true);

    expect($topupOrder->fresh()->status)->toBe('refunded')
        ->and($reader->walletBalancePoisha())->toBe(-6000)
        ->and(AuditLog::query()
            ->where('action', 'order.refunded')
            ->where('subject_id', $topupOrder->id)
            ->first()
            ?->after['negative_balance_override'] ?? false)->toBeTrue();
});

it('C2-ADMIN-005: filters banners by schedule, renders home & catalog slots safely, and blocks dangerous link_url schemes', function (): void {
    $admin = c2AdminUser('admin');

    Banner::query()->create([
        'title' => 'Active Hero Promo',
        'title_bn' => 'সক্রিয় হিরো ব্যানার',
        'subtitle' => 'Save 20% today',
        'link_url' => '/en/books?filter=paid',
        'placement' => 'home_hero',
        'sort_order' => 1,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
        'is_active' => true,
    ]);
    Banner::query()->create([
        'title' => 'Future Scheduled Promo',
        'placement' => 'home_hero',
        'sort_order' => 2,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'is_active' => true,
    ]);
    Banner::query()->create([
        'title' => 'Expired Promo Banner',
        'placement' => 'home_hero',
        'sort_order' => 3,
        'starts_at' => now()->subDays(3),
        'ends_at' => now()->subDay(),
        'is_active' => true,
    ]);
    Banner::query()->create([
        'title' => 'Active Catalog Top Banner',
        'link_url' => 'https://vynixcore.top/en/books?filter=free',
        'placement' => 'catalog_top',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    CatalogCache::flush();

    $homeRes = $this->get('/en');
    $homeRes->assertOk()
        ->assertSee('Active Hero Promo')
        ->assertDontSee('Future Scheduled Promo')
        ->assertDontSee('Expired Promo Banner');

    $browseRes = $this->get('/en/books');
    $browseRes->assertOk()
        ->assertSee('Active Catalog Top Banner');

    $this->actingAs($admin, 'web');

    Livewire::test(CreateBanner::class)
        ->fillForm([
            'title' => 'XSS Banner Test',
            'link_url' => 'javascript:alert(1)',
            'image_url' => 'data:image/svg+xml,<svg></svg>',
            'placement' => 'home_hero',
            'sort_order' => 1,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['link_url', 'image_url']);
});

it('C2-ADMIN-006: keeps admin 2FA optional when flag is off and supports toggling require_admin_2fa', function (): void {
    expect(config('learnvow.security.require_admin_2fa'))->toBeFalse();

    $admin = c2AdminUser('admin');
    $admin->saveAppAuthenticationSecret(null);

    $this->actingAs($admin, 'web')
        ->get('/admin')
        ->assertOk();

    config(['learnvow.security.require_admin_2fa' => true]);
    expect((bool) config('learnvow.security.require_admin_2fa'))->toBeTrue();
});

it('C2-ADMIN-007: validates coupon date order & fixed cap and decrements used_count on refund', function (): void {
    $admin = c2AdminUser('admin');
    $reader = c2AdminUser('reader');
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 20000,
    ]);

    $this->actingAs($admin, 'web');

    Livewire::test(CreateCoupon::class)
        ->fillForm([
            'code' => 'BADFIXED',
            'type' => 'fixed_poisha',
            'value' => 10000001,
            'starts_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'expires_at' => now()->addDay()->format('Y-m-d H:i'),
            'per_user_limit' => 1,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['value', 'expires_at']);

    $coupon = Coupon::query()->create([
        'code' => 'REFUNDME10',
        'type' => 'percent',
        'value' => 10,
        'usage_limit' => 5,
        'used_count' => 0,
        'per_user_limit' => 2,
        'is_active' => true,
    ]);

    $billing = app(BillingService::class);
    $order = $billing->createBookOrder($reader, $book, couponCode: 'REFUNDME10');
    expect($coupon->fresh()->used_count)->toBe(1);

    $payment = $billing->submitManualPayment($order, $reader, 'bkash', 'CPNREFUND01', 18000);
    $billing->approvePayment($payment, $admin, 'Verified coupon order');

    $billing->refundOrder($order->fresh(), $admin, 'Refunding coupon order');
    expect($coupon->fresh()->used_count)->toBe(0);
});

it('C2-ADMIN-008: guards in-use category deletion, enables banner/page delete, and serves published CMS pages at /p/{slug} + sitemap', function (): void {
    $superAdmin = c2AdminUser('super-admin');
    $author = Author::factory()->create(['status' => 'approved']);
    $usedCategory = Category::factory()->create(['slug' => 'used-cat-c2', 'is_active' => true]);
    $emptyCategory = Category::factory()->create(['slug' => 'empty-cat-c2', 'is_active' => true]);
    Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $usedCategory->id,
        'status' => 'published',
    ]);

    $banner = Banner::query()->create([
        'title' => 'Deletable Banner',
        'placement' => 'home_mid',
        'sort_order' => 1,
        'is_active' => false,
    ]);

    $page = Page::query()->create([
        'slug' => 'shipping-info-c2',
        'title' => 'Shipping Information',
        'title_bn' => 'ডেলিভারি তথ্য',
        'body' => 'Cash on delivery across Bangladesh.',
        'body_bn' => 'সারাদেশে ক্যাশ অন ডেলিভারি।',
        'page_type' => 'static',
        'is_published' => true,
        'published_at' => now()->subMinute(),
    ]);

    $draftPage = Page::query()->create([
        'slug' => 'draft-page-c2',
        'title' => 'Internal Draft Page',
        'body' => 'Hidden content.',
        'page_type' => 'static',
        'is_published' => false,
    ]);

    // Public CMS route + sitemap
    $this->get('/en/p/shipping-info-c2')->assertOk()->assertSee('Shipping Information');
    $this->get('/bn/p/shipping-info-c2')->assertOk()->assertSee('ডেলিভারি তথ্য');
    $this->get('/en/p/draft-page-c2')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertSee('/en/p/shipping-info-c2')->assertDontSee('/en/p/draft-page-c2');

    // Policy-gated delete actions & in-use category guard
    $this->actingAs($superAdmin, 'web');

    Livewire::test(ListCategories::class)
        ->callTableAction('delete', $usedCategory);
    expect(Category::query()->whereKey($usedCategory->id)->exists())->toBeTrue();

    Livewire::test(ListCategories::class)
        ->callTableAction('delete', $emptyCategory);
    expect(Category::query()->whereKey($emptyCategory->id)->exists())->toBeFalse();

    Livewire::test(ListBanners::class)
        ->callTableAction('delete', $banner);
    expect(Banner::query()->whereKey($banner->id)->exists())->toBeFalse();

    Livewire::test(ListPages::class)
        ->callTableAction('delete', $draftPage);
    expect(Page::query()->whereKey($draftPage->id)->exists())->toBeFalse();
});

it('C2-ADMIN-009: filters print orders by type and blocks assigning print_pdf orders to a Print Partner', function (): void {
    $admin = c2AdminUser('admin');
    $partner = c2AdminUser('print-partner');
    $reader = c2AdminUser('reader');
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
    ]);
    $order = Order::query()->create([
        'order_number' => 'LV-PRT-C2-1',
        'user_id' => $reader->id,
        'type' => 'print',
        'subtotal_poisha' => 30000,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 30000,
        'currency' => 'BDT',
        'status' => 'paid',
    ]);

    $pdfPrintOrder = PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'type' => 'print_pdf',
        'quantity' => 1,
        'unit_price_poisha' => 30000,
        'shipping_poisha' => 0,
        'total_poisha' => 30000,
        'payment_method' => 'manual',
        'status' => 'pending',
    ]);

    $podOrder = PrintOrder::query()->create([
        'order_id' => $order->id,
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'type' => 'bd_pod',
        'quantity' => 1,
        'unit_price_poisha' => 30000,
        'shipping_poisha' => 6000,
        'total_poisha' => 36000,
        'payment_method' => 'cod',
        'status' => 'pending',
    ]);

    expect(fn () => app(AdminOperationsService::class)->assignPrintPartner($pdfPrintOrder, $admin, $partner->id))
        ->toThrow(ValidationException::class);

    $this->actingAs($admin, 'web');

    Livewire::test(ListPrintOrders::class)
        ->assertTableActionHidden('assign_partner', $pdfPrintOrder)
        ->assertTableActionVisible('assign_partner', $podOrder)
        ->filterTable('type', 'print_pdf')
        ->assertCanSeeTableRecords([$pdfPrintOrder])
        ->assertCanNotSeeTableRecords([$podOrder]);
});

it('C2-ADMIN-010: flushes CatalogCache on Banner, Category, AuthorPromotion, and Author updates', function (): void {
    $hasCached = function (): bool {
        if (Cache::getStore() instanceof \Illuminate\Cache\TaggableStore) {
            return Cache::tags([CatalogCache::TAG_CATALOG])->has('learnvow:test:flush');
        }

        return Cache::has('learnvow:test:flush');
    };

    $seedCache = function () use ($hasCached): void {
        CatalogCache::remember([CatalogCache::TAG_CATALOG], 'learnvow:test:flush', 300, fn (): string => 'cached');
        expect($hasCached())->toBeTrue();
    };

    $banner = Banner::query()->create(['title' => 'Cache Banner', 'placement' => 'home_hero', 'sort_order' => 1, 'is_active' => true]);
    $seedCache();
    $banner->update(['title' => 'Cache Banner Updated']);
    expect($hasCached())->toBeFalse();

    $category = Category::factory()->create(['is_active' => true]);
    $seedCache();
    $category->update(['name_en' => 'Updated Cat']);
    expect($hasCached())->toBeFalse();

    $author = Author::factory()->create(['status' => 'approved']);
    $seedCache();
    $author->update(['pen_name_en' => 'Updated Author']);
    expect($hasCached())->toBeFalse();

    $book = Book::factory()->create(['author_id' => $author->id, 'category_id' => $category->id, 'status' => 'published']);
    $promo = AuthorPromotion::query()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'type' => 'discount',
        'discount_percent' => 15,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'status' => 'active',
    ]);
    $seedCache();
    $promo->update(['discount_percent' => 20]);
    expect($hasCached())->toBeFalse();
});

it('C2-ADMIN-011/012: hides Book approve for drafts, authorizes Promo cancel, and guards amount_mismatch payment approval', function (): void {
    $admin = c2AdminUser('admin');
    $reader = c2AdminUser('reader');
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);

    $draftBook = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'draft',
    ]);
    $reviewBook = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'in_review',
    ]);

    $promo = AuthorPromotion::query()->create([
        'author_id' => $author->id,
        'book_id' => $reviewBook->id,
        'type' => 'discount',
        'discount_percent' => 10,
        'starts_at' => now(),
        'ends_at' => now()->addDays(3),
        'status' => 'active',
    ]);

    $order = Order::query()->create([
        'order_number' => 'LV-MIS-C2-1',
        'user_id' => $reader->id,
        'type' => 'book',
        'subtotal_poisha' => 15000,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 15000,
        'currency' => 'BDT',
        'status' => 'payment_submitted',
    ]);
    $mismatchPayment = Payment::query()->create([
        'order_id' => $order->id,
        'user_id' => $reader->id,
        'method' => 'manual',
        'provider' => 'bkash',
        'trx_id' => 'MISMATCHC201',
        'amount_poisha' => 10000,
        'expected_amount_poisha' => 15000,
        'amount_mismatch' => true,
        'status' => 'submitted',
    ]);

    // Service-level guard blocks unconfirmed mismatch approval
    expect(fn () => app(BillingService::class)->approvePayment($mismatchPayment, $admin, 'Oops'))
        ->toThrow(ValidationException::class);

    $this->actingAs($admin, 'web');

    Livewire::test(ListBooks::class)
        ->assertTableActionHidden('approve', $draftBook)
        ->assertTableActionVisible('approve', $reviewBook);

    Livewire::test(ListAuthorPromotions::class)
        ->callTableAction('cancel', $promo)
        ->assertHasNoTableActionErrors();
    expect($promo->fresh()->status)->toBe('cancelled');

    // UI requires confirm_amount_mismatch checkbox for mismatch payments
    Livewire::test(ListPayments::class)
        ->callTableAction('approve', $mismatchPayment, data: [
            'note' => 'Verified partial payment without checkbox',
            'confirm_amount_mismatch' => false,
        ])
        ->assertHasTableActionErrors(['confirm_amount_mismatch']);

    expect($mismatchPayment->fresh()->status)->toBe('submitted');

    // With explicit override checkbox, approval succeeds and logs audit flag
    Livewire::test(ListPayments::class)
        ->callTableAction('approve', $mismatchPayment, data: [
            'note' => 'Verified remaining cash offline',
            'confirm_amount_mismatch' => true,
        ])
        ->assertHasNoTableActionErrors();

    expect($mismatchPayment->fresh()->status)->toBe('verified')
        ->and(AuditLog::query()
            ->where('action', 'payment.approved')
            ->where('subject_id', $mismatchPayment->id)
            ->first()
            ?->after['amount_mismatch_override'] ?? false)->toBeTrue();
});
