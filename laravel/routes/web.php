<?php

use App\Http\Controllers\AccountDeviceController;
use App\Http\Controllers\AdminFinanceExportController;
use App\Http\Controllers\Api\V1\OfflineDownloadController;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\AuthorApplicationWebController;
use App\Http\Controllers\AuthorStudioWebController;
use App\Http\Controllers\BillingWebController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ReaderWebController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');

Route::post('/locale', [LocaleController::class, 'switch'])
    ->name('locale.switch');

Route::post('/locale/numerals', [LocaleController::class, 'toggleNumerals'])
    ->name('locale.numerals');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login/otp', [WebAuthController::class, 'requestOtp'])
        ->middleware('throttle:otp')
        ->name('login.otp');

    Route::post('/login/otp/verify', [WebAuthController::class, 'verifyOtp'])
        ->middleware('throttle:otp-verify')
        ->name('login.otp.verify');

    Route::post('/login/email', [WebAuthController::class, 'loginWithEmail'])
        ->middleware('throttle:auth')
        ->name('login.email');

    Route::get('/auth/google/redirect', [WebAuthController::class, 'redirectToGoogle'])
        ->middleware('throttle:auth')
        ->name('auth.google.redirect');

    Route::get('/auth/google/callback', [WebAuthController::class, 'handleGoogleCallback'])
        ->middleware('throttle:auth')
        ->name('auth.google.callback');
});

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::post('/logout', [WebAuthController::class, 'logout'])
        ->name('logout');

    Route::get('/become-author', [AuthorApplicationWebController::class, 'show'])
        ->name('author.apply');

    Route::post('/become-author', [AuthorApplicationWebController::class, 'store'])
        ->name('author.apply.store');

    Route::post('/authors/{slug}/follow', [CatalogController::class, 'toggleFollow'])
        ->name('author.follow');

    Route::get('/reader/{slug}/notebook', [ReaderWebController::class, 'notebook'])
        ->middleware('reader.headers')
        ->name('reader.notebook');

    // Checkout, Account Balance ("অ্যাকাউন্ট ব্যালেন্স"), Gift Redemption, Invoices & LearnVow Premium (noindex)
    Route::get('/checkout/books/{slug}', [BillingWebController::class, 'showBookCheckout'])
        ->name('checkout.book');

    Route::post('/checkout/books/{slug}', [BillingWebController::class, 'processBookCheckout'])
        ->middleware('throttle:payments')
        ->name('checkout.book.store');

    Route::get('/orders/{order}', [BillingWebController::class, 'showOrder'])
        ->name('orders.show');

    Route::get('/orders/{order}/invoice', [BillingWebController::class, 'downloadInvoice'])
        ->name('orders.invoice');

    Route::get('/wallet', [BillingWebController::class, 'showWallet'])
        ->name('wallet.index');

    Route::post('/wallet/topup', [BillingWebController::class, 'submitWalletTopup'])
        ->middleware('throttle:payments')
        ->name('wallet.topup');

    Route::get('/gifts/redeem', [BillingWebController::class, 'showRedeemGift'])
        ->name('gifts.redeem');

    Route::post('/gifts/redeem', [BillingWebController::class, 'redeemGift'])
        ->middleware('throttle:payments')
        ->name('gifts.redeem.store');

    Route::get('/subscription', [BillingWebController::class, 'showSubscription'])
        ->name('subscription.show');

    Route::post('/subscription/trial', [BillingWebController::class, 'startTrial'])
        ->middleware('throttle:payments')
        ->name('subscription.trial');

    Route::post('/subscription/renew', [BillingWebController::class, 'renewSubscription'])
        ->middleware('throttle:payments')
        ->name('subscription.renew');

    Route::post('/subscription/auto-renew', [BillingWebController::class, 'updateAutoRenew'])
        ->middleware('throttle:payments')
        ->name('subscription.auto_renew');

    Route::post('/subscription/cancel', [BillingWebController::class, 'cancelSubscription'])
        ->middleware('throttle:payments')
        ->name('subscription.cancel');

    // User Device Management Screen (max 3 active devices)
    Route::get('/account/devices', [AccountDeviceController::class, 'index'])
        ->name('account.devices.index');

    Route::delete('/account/devices/{device}', [AccountDeviceController::class, 'destroy'])
        ->name('account.devices.destroy');

    // Author Studio Web (strictly approved `author` add-on role only, noindex)
    Route::prefix('author')
        ->middleware('author.approved')
        ->group(function (): void {
            Route::get('/dashboard', [AuthorStudioWebController::class, 'dashboard'])
                ->name('author.dashboard');

            Route::get('/books/create', [AuthorStudioWebController::class, 'createBook'])
                ->name('author.books.create');

            Route::post('/books', [AuthorStudioWebController::class, 'storeBook'])
                ->name('author.books.store');

            Route::get('/books/{book}/edit', [AuthorStudioWebController::class, 'editBook'])
                ->name('author.books.edit');

            Route::put('/books/{book}', [AuthorStudioWebController::class, 'updateBook'])
                ->name('author.books.update');

            Route::post('/books/{book}/submit', [AuthorStudioWebController::class, 'submitBook'])
                ->name('author.books.submit');

            Route::get('/earnings', [AuthorStudioWebController::class, 'earnings'])
                ->name('author.earnings');

            Route::get('/payouts', [AuthorStudioWebController::class, 'payouts'])
                ->name('author.payouts');

            Route::post('/payouts', [AuthorStudioWebController::class, 'requestPayout'])
                ->middleware('throttle:payments')
                ->name('author.payouts.request');

            Route::get('/payouts/{payout}/statement', [AuthorStudioWebController::class, 'payoutStatement'])
                ->name('author.payouts.statement');

            Route::get('/promotions', [AuthorStudioWebController::class, 'promotions'])
                ->name('author.promotions');

            Route::post('/promotions', [AuthorStudioWebController::class, 'storePromotion'])
                ->name('author.promotions.store');

            Route::post('/promotions/{promotion}/cancel', [AuthorStudioWebController::class, 'cancelPromotion'])
                ->name('author.promotions.cancel');
        });

    // Super Admin ONLY finance Excel exports (enforced via Gate::authorize('finance.export'))
    Route::prefix('admin/exports')
        ->middleware('throttle:payments')
        ->group(function (): void {
            Route::get('/orders', [AdminFinanceExportController::class, 'orders'])
                ->name('admin.exports.orders');

            Route::get('/payouts', [AdminFinanceExportController::class, 'payouts'])
                ->name('admin.exports.payouts');
        });
});

// Direct DRM-free EPUB download for free / public-domain books (no watermark, clearly labeled)
Route::get('/books/{slug}/download-free', [OfflineDownloadController::class, 'downloadFree'])
    ->middleware('throttle:downloads')
    ->name('books.download_free');

// Web Reader (noindex + strict CSP; blocked in robots.txt; streams sample or entitled chapters)
Route::get('/reader/{slug}', [ReaderWebController::class, 'show'])
    ->middleware('reader.headers')
    ->name('reader.show');

// Public Catalog (unprefixed default + localized /{locale}/...)
Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/books', [CatalogController::class, 'browse'])->name('books.index');
Route::get('/search', [CatalogController::class, 'browse'])->name('search');
Route::get('/categories/{slug}', [CatalogController::class, 'category'])->name('categories.show');
Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('books.show');
Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('authors.show');

Route::prefix('{locale}')
    ->whereIn('locale', ['en', 'bn'])
    ->group(function (): void {
        Route::get('/', [CatalogController::class, 'home'])->name('home.localized');
        Route::get('/books', [CatalogController::class, 'browse'])->name('books.index.localized');
        Route::get('/search', [CatalogController::class, 'browse'])->name('search.localized');
        Route::get('/categories/{slug}', [CatalogController::class, 'category'])->name('categories.show.localized');
        Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('books.show.localized');
        Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('authors.show.localized');
    });
