<?php

use App\Http\Controllers\AccountDeviceController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\AdminFinanceExportController;
use App\Http\Controllers\Api\V1\OfflineDownloadController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\AuthorApplicationWebController;
use App\Http\Controllers\AuthorStudioWebController;
use App\Http\Controllers\BillingWebController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GrowthWebController;
use App\Http\Controllers\LegalAndSeoController;
use App\Http\Controllers\LibraryEngagementWebController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PrintWebController;
use App\Http\Controllers\ReaderWebController;
use App\Http\Controllers\ReadingCircleWebController;
use App\Http\Controllers\ReadingInsightsWebController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportWebController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');

Route::get('/llms.txt', [LegalAndSeoController::class, 'llmsTxt'])
    ->name('llms.txt');

Route::post('/locale', [LocaleController::class, 'switch'])
    ->name('locale.switch');

Route::post('/locale/numerals', [LocaleController::class, 'toggleNumerals'])
    ->name('locale.numerals');

Route::post('/contact', [LegalAndSeoController::class, 'submitContact'])
    ->middleware('throttle:auth')
    ->name('contact.submit');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])
        ->name('login');

    Route::get('/{locale}/login', [WebAuthController::class, 'showLogin'])
        ->whereIn('locale', ['en', 'bn'])
        ->name('login.localized');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])
        ->name('password.request');

    Route::get('/{locale}/forgot-password', [PasswordResetController::class, 'showForgotForm'])
        ->whereIn('locale', ['en', 'bn'])
        ->name('password.request.localized');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:auth')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:auth')
        ->name('password.update');

    Route::post('/login/otp', [WebAuthController::class, 'requestOtp'])
        ->middleware('throttle:otp')
        ->name('login.otp');

    Route::post('/login/otp/verify', [WebAuthController::class, 'verifyOtp'])
        ->middleware('throttle:otp-verify')
        ->name('login.otp.verify');

    Route::post('/login/email', [WebAuthController::class, 'loginWithEmail'])
        ->middleware('throttle:auth')
        ->name('login.email');

    Route::post('/register', [WebAuthController::class, 'registerWithEmail'])
        ->middleware('throttle:auth')
        ->name('register.email');

    Route::get('/auth/google/redirect', [WebAuthController::class, 'redirectToGoogle'])
        ->middleware('throttle:auth')
        ->name('auth.google.redirect');

    Route::get('/auth/google/callback', [WebAuthController::class, 'handleGoogleCallback'])
        ->middleware('throttle:auth')
        ->name('auth.google.callback');
});

// Signed 1-click email verification link (works whether user is logged in or clicks from mail app)
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verifyLink'])
    ->middleware(['signed', 'throttle:auth'])
    ->name('verification.verify');

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');

    Route::post('/email/verify/code', [EmailVerificationController::class, 'verifyCode'])
        ->middleware('throttle:email-otp-verify')
        ->name('verification.code');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:email-otp')
        ->name('verification.send');

    Route::get('/phone/verify', [PhoneVerificationController::class, 'show'])
        ->name('phone.verify.notice');

    Route::post('/phone/verify/otp', [PhoneVerificationController::class, 'requestOtp'])
        ->middleware('throttle:otp')
        ->name('phone.verify.otp');

    Route::post('/phone/verify/confirm', [PhoneVerificationController::class, 'verifyOtp'])
        ->middleware('throttle:otp-verify')
        ->name('phone.verify.confirm');

    // Reads user_books — useless and empty without a session, so never served to a Guest.
    Route::get('/offline-library', [ReaderWebController::class, 'offlineLibrary'])
        ->name('offline.library');

    Route::get('/library', [LibraryEngagementWebController::class, 'library'])
        ->name('library.index');

    Route::get('/{locale}/library', [LibraryEngagementWebController::class, 'library'])
        ->whereIn('locale', ['en', 'bn'])
        ->name('library.index.localized');

    Route::get('/my-library', [LibraryEngagementWebController::class, 'library'])
        ->name('library.my');

    Route::get('/{locale}/my-library', [LibraryEngagementWebController::class, 'library'])
        ->whereIn('locale', ['en', 'bn'])
        ->name('library.my.localized');

    Route::get('/support', [SupportWebController::class, 'index'])
        ->name('support.index');

    Route::get('/support-chat', [SupportWebController::class, 'index'])
        ->name('support.chat');

    Route::get('/support-tickets', [SupportWebController::class, 'index'])
        ->name('support.tickets');

    Route::get('/{locale}/support', [SupportWebController::class, 'index'])
        ->whereIn('locale', ['en', 'bn'])
        ->name('support.index.localized');

    Route::get('/{locale}/support-chat', [SupportWebController::class, 'index'])
        ->whereIn('locale', ['en', 'bn'])
        ->name('support.chat.localized');

    Route::post('/support', [SupportWebController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('support.store');

    Route::post('/support/{ticket}/reply', [SupportWebController::class, 'reply'])
        ->middleware('throttle:auth')
        ->name('support.reply');

    Route::get('/account/profile', [AccountProfileController::class, 'show'])
        ->name('account.profile');

    Route::put('/account/profile', [AccountProfileController::class, 'update'])
        ->name('account.profile.update');

    Route::put('/account/password', [AccountProfileController::class, 'updatePassword'])
        ->middleware('throttle:auth')
        ->name('account.profile.password');

    Route::put('/account/notifications', [AccountProfileController::class, 'updateNotifications'])
        ->name('account.profile.notifications');

    Route::delete('/account/profile', [AccountProfileController::class, 'destroy'])
        ->name('account.profile.destroy');

    Route::post('/logout', [WebAuthController::class, 'logout'])
        ->name('logout');

    Route::post('/print-partner/switch-account', function (\Illuminate\Http\Request $request) {
        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/print-partner/login')
            ->with('status', __('auth.signed_out_switch_partner'));
    })->name('print_partner.switch_account');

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
        ->middleware('verified.purchase')
        ->name('checkout.book');

    Route::post('/checkout/books/{slug}', [BillingWebController::class, 'processBookCheckout'])
        ->middleware(['verified.purchase', 'throttle:payments'])
        ->name('checkout.book.store');

    Route::get('/orders', [BillingWebController::class, 'listOrders'])
        ->name('orders.index');

    Route::get('/orders/{order}', [BillingWebController::class, 'showOrder'])
        ->name('orders.show');

    Route::post('/orders/{order}/fix-trx', [BillingWebController::class, 'fixTrx'])
        ->middleware(['verified.purchase', 'throttle:payments'])
        ->name('orders.fix_trx');

    Route::get('/orders/{order}/invoice', [BillingWebController::class, 'downloadInvoice'])
        ->name('orders.invoice');

    Route::get('/wallet', [BillingWebController::class, 'showWallet'])
        ->name('wallet.index');

    Route::post('/wallet/topup', [BillingWebController::class, 'submitWalletTopup'])
        ->middleware(['verified.purchase', 'throttle:payments'])
        ->name('wallet.topup');

    Route::get('/gifts/redeem', [BillingWebController::class, 'showRedeemGift'])
        ->middleware('feature:gifts')
        ->name('gifts.redeem');

    Route::post('/gifts/redeem', [BillingWebController::class, 'redeemGift'])
        ->middleware(['feature:gifts', 'throttle:payments'])
        ->name('gifts.redeem.store');

    // Wishlist & Collections / Shelves (feature:wishlist_collections)
    Route::middleware('feature:wishlist_collections')->group(function (): void {
        Route::get('/wishlist', [LibraryEngagementWebController::class, 'wishlist'])->name('wishlist.index');
        Route::post('/books/{slug}/wishlist', [LibraryEngagementWebController::class, 'toggleWishlist'])->name('wishlist.toggle');
        Route::get('/collections', [LibraryEngagementWebController::class, 'collections'])->name('collections.index');
        Route::get('/{locale}/collections', [LibraryEngagementWebController::class, 'collections'])
            ->whereIn('locale', ['en', 'bn'])
            ->name('collections.index.localized');
        Route::post('/collections', [LibraryEngagementWebController::class, 'storeCollection'])->name('collections.store');
        Route::delete('/collections/{collection}', [LibraryEngagementWebController::class, 'destroyCollection'])->name('collections.destroy');
        Route::post('/collections/{collection}/books', [LibraryEngagementWebController::class, 'addBookToCollection'])->name('collections.books.add');
        Route::delete('/collections/{collection}/books/{book}', [LibraryEngagementWebController::class, 'removeBookFromCollection'])->name('collections.books.remove');
        Route::patch('/collections/{collection}/reorder', [LibraryEngagementWebController::class, 'reorderCollection'])->name('collections.reorder');
    });

    // Reader Reviews & Author Replies (feature:reviews)
    Route::middleware('feature:reviews')->group(function (): void {
        Route::post('/books/{slug}/reviews', [LibraryEngagementWebController::class, 'storeReview'])->name('books.reviews.store');
        Route::post('/reviews/{review}/reply', [LibraryEngagementWebController::class, 'replyToReview'])->name('reviews.reply');
    });

    // Reading Goals, Streaks, Stats, For You & My Vocabulary / Flashcards (feature:reading_insights)
    Route::middleware('feature:reading_insights')->group(function (): void {
        Route::get('/reading-stats', [ReadingInsightsWebController::class, 'stats'])->name('reading-stats.index');
        Route::post('/reading-stats/goal', [ReadingInsightsWebController::class, 'updateGoal'])->name('reading-stats.goal');
        Route::get('/vocabulary', [ReadingInsightsWebController::class, 'vocabulary'])->name('vocabulary.index');
        Route::post('/vocabulary', [ReadingInsightsWebController::class, 'storeVocabulary'])->name('vocabulary.store');
        Route::get('/vocabulary/quiz', [ReadingInsightsWebController::class, 'quiz'])->name('vocabulary.quiz');
        Route::post('/vocabulary/{entry}/answer', [ReadingInsightsWebController::class, 'answerQuiz'])->name('vocabulary.quiz.answer');
    });

    // Referral Dashboard (feature:referrals)
    Route::get('/referrals', [GrowthWebController::class, 'referrals'])
        ->middleware('feature:referrals')
        ->name('referrals.index');

    // In-App Notifications Center (feature:notifications)
    Route::middleware('feature:notifications')->group(function (): void {
        Route::get('/notifications', [GrowthWebController::class, 'notifications'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [GrowthWebController::class, 'markNotificationRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [GrowthWebController::class, 'markAllNotificationsRead'])->name('notifications.read_all');
    });

    // Quote Card Creation (feature:quote_cards)
    Route::post('/highlights/{highlight}/quote-card', [GrowthWebController::class, 'createQuoteCard'])
        ->middleware('feature:quote_cards')
        ->name('quotes.create');

    // Reading Circles Authenticated Actions (feature:reading_circles)
    Route::middleware('feature:reading_circles')->group(function (): void {
        Route::post('/clubs', [ReadingCircleWebController::class, 'store'])->name('clubs.store');
        Route::post('/clubs/{slug}/join', [ReadingCircleWebController::class, 'join'])->name('clubs.join');
        Route::delete('/clubs/{slug}/leave', [ReadingCircleWebController::class, 'leave'])->name('clubs.leave');
        Route::post('/clubs/{slug}/posts', [ReadingCircleWebController::class, 'storePost'])->name('clubs.posts.store');
        Route::patch('/clubs/{slug}/posts/{post}/moderate', [ReadingCircleWebController::class, 'moderatePost'])->name('clubs.posts.moderate');
    });

    Route::get('/subscription', [BillingWebController::class, 'showSubscription'])
        ->name('subscription.show');

    Route::post('/subscription/trial', [BillingWebController::class, 'startTrial'])
        ->middleware(['verified.purchase', 'throttle:payments'])
        ->name('subscription.trial');

    Route::post('/subscription/renew', [BillingWebController::class, 'renewSubscription'])
        ->middleware(['verified.purchase', 'throttle:payments'])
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

    // Abuse & Copyright Takedown Reports (LV-101 — 48h SLA)
    // GET /reports lists the signed-in user's OWN reports; without it the path answered
    // POST only and a reader had no way to see what became of a report they filed.
    Route::get('/reports', [\App\Http\Controllers\ReportWebController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/create', [\App\Http\Controllers\ReportWebController::class, 'create'])
        ->name('reports.create');

    Route::post('/reports', [\App\Http\Controllers\ReportWebController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('reports.store');

    // Local Bangladesh Print-on-Demand (bd_pod) & Licensed Watermarked Print-Ready PDF (print_pdf)
    Route::get('/books/{slug}/print', [PrintWebController::class, 'show'])
        ->name('print.show');

    Route::post('/books/{slug}/print-order', [PrintWebController::class, 'storePodOrder'])
        ->middleware(['verified.purchase', 'throttle:payments'])
        ->name('print.order.store');

    Route::post('/books/{slug}/print-pdf', [PrintWebController::class, 'storePrintPdfOrder'])
        ->middleware(['verified.purchase', 'throttle:payments'])
        ->name('print.pdf.store');

    Route::get('/print-orders', [PrintWebController::class, 'index'])
        ->name('print_orders.index');

    Route::get('/print-pdfs/{pdfDownload}/download', [PrintWebController::class, 'downloadPdf'])
        ->middleware('throttle:downloads')
        ->name('print_pdfs.download');

    // Author Studio Web (strictly approved `author` add-on role only, noindex)
    Route::prefix('author')
        ->middleware('author.approved')
        ->group(function (): void {
            Route::get('/dashboard', [AuthorStudioWebController::class, 'dashboard'])
                ->name('author.dashboard');

            Route::get('/books', [AuthorStudioWebController::class, 'books'])
                ->name('author.books.index');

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

            Route::get('/analytics', [AuthorStudioWebController::class, 'analytics'])
                ->name('author.analytics');

            Route::get('/reviews', [AuthorStudioWebController::class, 'reviews'])
                ->name('author.reviews');

            Route::get('/earnings', [AuthorStudioWebController::class, 'earnings'])
                ->name('author.earnings');

            Route::get('/pool', [AuthorStudioWebController::class, 'pool'])
                ->name('author.pool');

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

            Route::get('/audio', [AuthorStudioWebController::class, 'audio'])
                ->name('author.audio');

            Route::get('/print-copies', [AuthorStudioWebController::class, 'printCopies'])
                ->name('author.print_copies');

            Route::get('/settings', [AuthorStudioWebController::class, 'settings'])
                ->name('author.settings');

            Route::put('/settings', [AuthorStudioWebController::class, 'updateSettings'])
                ->name('author.settings.update');

            Route::put('/settings/bkash', [AuthorStudioWebController::class, 'updateBkash'])
                ->middleware('throttle:payments')
                ->name('author.settings.bkash');

            Route::get('/tax-kyc', [AuthorStudioWebController::class, 'taxKyc'])
                ->name('author.tax_kyc');
        });

    // Support / Admin alias routes
    Route::get('/admin/support-escalations', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()?->can('viewAny', \App\Models\SupportTicket::class), 403);

        return redirect('/admin/escalations');
    })->name('admin.support_escalations.alias');

    Route::get('/admin/support-faqs', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()?->can('viewAny', \App\Models\Faq::class), 403);

        return redirect('/admin/faqs');
    })->name('admin.support_faqs.alias');

    // Super Admin ONLY finance Excel exports & alias routes (enforced via Gate::authorize('settings.manage'))
    Route::get('/admin/subscription-pool', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()?->can('settings.manage'), 403);

        return redirect('/admin/pool');
    })->name('admin.subscription_pool.alias');

    Route::prefix('admin/exports')
        ->middleware('throttle:payments')
        ->group(function (): void {
            Route::get('/orders', [AdminFinanceExportController::class, 'orders'])
                ->name('admin.exports.orders');

            Route::get('/payouts', [AdminFinanceExportController::class, 'payouts'])
                ->name('admin.exports.payouts');
        });
});

// Localized Author Studio redirects (e.g. /bn/author/dashboard -> /author/dashboard while setting locale)
Route::get('/{locale}/author/{any?}', function (\Illuminate\Http\Request $request, string $locale, ?string $any = null) {
    $request->session()->put('locale', $locale);
    if ($request->user() !== null && $request->user()->locale !== $locale) {
        $request->user()->forceFill(['locale' => $locale])->save();
    }
    $target = '/author'.($any ? '/'.$any : '/dashboard');

    return redirect($target)->withCookie(cookie('learnvow_locale', $locale, 60 * 24 * 365));
})->whereIn('locale', ['en', 'bn'])->where('any', '.*');

Route::redirect('/author', '/author/dashboard');

// Direct DRM-free EPUB download for free / public-domain books (no watermark, clearly labeled)
Route::get('/books/{slug}/download-free', [OfflineDownloadController::class, 'downloadFree'])
    ->middleware('throttle:downloads')
    ->name('books.download_free');

// Signed one-time handoff from the mobile API into the authenticated web reader session
Route::get('/reader/session/{token}', [ReaderWebController::class, 'handoff'])
    ->middleware(['signed', 'throttle:auth'])
    ->name('reader.handoff');

// Web Reader & Polished Audiobook Player (noindex + strict CSP; blocked in robots.txt)
Route::get('/reader/{slug}', [ReaderWebController::class, 'show'])
    ->middleware('reader.headers')
    ->name('reader.show');

Route::get('/audiobook/{slug}', [ReaderWebController::class, 'audiobook'])
    ->middleware(['feature:tts_audiobook', 'reader.headers'])
    ->name('audiobook.show');

// Shareable Quote Cards (public SEO + OG card)
Route::middleware('feature:quote_cards')->group(function (): void {
    Route::get('/quotes/{token}', [GrowthWebController::class, 'showQuoteCard'])->name('quotes.show');
    Route::get('/quotes/{token}/image', [GrowthWebController::class, 'quoteCardImage'])->name('quotes.image');
});

// Public Catalog, Legal, FAQ, Series & Reading Circles (unprefixed default + localized /{locale}/...)
Route::middleware('public.cache:60')->group(function (): void {
    Route::get('/', [CatalogController::class, 'home'])->name('home');
    Route::get('/books', [CatalogController::class, 'browse'])->name('books.index');
    Route::get('/search', [CatalogController::class, 'browse'])->name('search');
    Route::get('/categories/{slug}', [CatalogController::class, 'category'])->name('categories.show');
    Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('books.show');
    Route::get('/books/{slug}/license', [CatalogController::class, 'bookLicense'])->name('books.license');
    Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('authors.show');
    Route::get('/help', [LegalAndSeoController::class, 'faq'])->name('help.faq');
    Route::get('/about', [LegalAndSeoController::class, 'about'])->name('about');
    Route::get('/contact', [LegalAndSeoController::class, 'contact'])->name('contact');
    Route::redirect('/faq', '/help', 301)->name('faq.redirect');
    Route::get('/legal/{slug}', [LegalAndSeoController::class, 'legal'])->name('legal.show');
    Route::get('/p/{slug}', [LegalAndSeoController::class, 'cmsPage'])->name('pages.show');
    Route::get('/royalty-policy', [LegalAndSeoController::class, 'royaltyPolicy'])->name('royalty.policy');
    Route::get('/publishing-guide', [LegalAndSeoController::class, 'publishingGuide'])->name('publishing.guide');
    Route::get('/blog', [LegalAndSeoController::class, 'blogIndex'])->name('blog.index');
    Route::get('/blog/{slug}', [LegalAndSeoController::class, 'blogShow'])->name('blog.show');
    Route::get('/series/{slug}', [LibraryEngagementWebController::class, 'series'])
        ->middleware('feature:wishlist_collections')
        ->name('series.show');
    Route::get('/clubs', [ReadingCircleWebController::class, 'index'])
        ->middleware('feature:reading_circles')
        ->name('clubs.index');
    Route::get('/clubs/{slug}', [ReadingCircleWebController::class, 'show'])
        ->middleware('feature:reading_circles')
        ->name('clubs.show');

    Route::prefix('{locale}')
        ->whereIn('locale', ['en', 'bn'])
        ->group(function (): void {
            Route::get('/', [CatalogController::class, 'home'])->name('home.localized');
            Route::get('/books', [CatalogController::class, 'browse'])->name('books.index.localized');
            Route::get('/search', [CatalogController::class, 'browse'])->name('search.localized');
            Route::get('/categories/{slug}', [CatalogController::class, 'category'])->name('categories.show.localized');
            Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('books.show.localized');
            Route::get('/books/{slug}/license', [CatalogController::class, 'bookLicense'])->name('books.license.localized');
            Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('authors.show.localized');
            Route::get('/help', [LegalAndSeoController::class, 'faq'])->name('help.faq.localized');
            Route::get('/about', [LegalAndSeoController::class, 'about'])->name('about.localized');
            Route::get('/contact', [LegalAndSeoController::class, 'contact'])->name('contact.localized');
            Route::get('/legal/{slug}', [LegalAndSeoController::class, 'legal'])->name('legal.show.localized');
            Route::get('/p/{slug}', [LegalAndSeoController::class, 'cmsPage'])->name('pages.show.localized');
            Route::get('/royalty-policy', [LegalAndSeoController::class, 'royaltyPolicy'])->name('royalty.policy.localized');
            Route::get('/publishing-guide', [LegalAndSeoController::class, 'publishingGuide'])->name('publishing.guide.localized');
            Route::get('/blog', [LegalAndSeoController::class, 'blogIndex'])->name('blog.index.localized');
            Route::get('/blog/{slug}', [LegalAndSeoController::class, 'blogShow'])->name('blog.show.localized');
            Route::get('/series/{slug}', [LibraryEngagementWebController::class, 'series'])
                ->middleware('feature:wishlist_collections')
                ->name('series.show.localized');
            Route::get('/clubs', [ReadingCircleWebController::class, 'index'])
                ->middleware('feature:reading_circles')
                ->name('clubs.index.localized');
            Route::get('/clubs/{slug}', [ReadingCircleWebController::class, 'show'])
                ->middleware('feature:reading_circles')
                ->name('clubs.show.localized');
        });
});
