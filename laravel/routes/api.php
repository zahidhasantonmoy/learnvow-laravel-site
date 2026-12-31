<?php

use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\Api\V1\AudiobookController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorApplicationController;
use App\Http\Controllers\Api\V1\AuthorStudioController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\DictionaryController;
use App\Http\Controllers\Api\V1\EngagementController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InstagramWebhookController;
use App\Http\Controllers\Api\V1\LocalPresignedUploadController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MessengerWebhookController;
use App\Http\Controllers\Api\V1\OfflineDownloadController;
use App\Http\Controllers\Api\V1\PasswordResetApiController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Http\Controllers\Api\V1\PrintController;
use App\Http\Controllers\Api\V1\ReaderChapterController;
use App\Http\Controllers\Api\V1\ReaderSessionController;
use App\Http\Controllers\Api\V1\ReaderSyncController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SmsGatewayController;
use App\Http\Controllers\Api\V1\TelegramWebhookController;
use App\Http\Controllers\Api\V1\WhatsAppWebhookController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\SupportWebController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', [HealthController::class, 'show'])->name('api.v1.health');

    // Public Catalog API (Guest-visible, rate-limited, API Resources, no raw storage paths)
    Route::middleware('throttle:60,1')->group(function (): void {
        Route::get('/books', [CatalogController::class, 'books'])->name('api.v1.books.index');
        Route::get('/books/{slug}', [CatalogController::class, 'book'])->name('api.v1.books.show');
        Route::get('/search', [CatalogController::class, 'search'])->name('api.v1.search');
        Route::get('/categories', [CatalogController::class, 'categories'])->name('api.v1.categories.index');
        Route::get('/authors/{slug}', [CatalogController::class, 'author'])->name('api.v1.authors.show');
        Route::get('/series/{slug}', [EngagementController::class, 'showSeries'])
            ->middleware('feature:wishlist_collections')
            ->name('api.v1.series.show');
        Route::get('/quote-cards/{token}', [EngagementController::class, 'showQuoteCard'])
            ->middleware('feature:quote_cards')
            ->name('api.v1.quote_cards.show');
        Route::get('/clubs', [EngagementController::class, 'listClubs'])
            ->middleware('feature:reading_circles')
            ->name('api.v1.clubs.index');
        Route::get('/clubs/{slug}', [EngagementController::class, 'showClub'])
            ->middleware('feature:reading_circles')
            ->name('api.v1.clubs.show');
    });

    // Reader Chapter Streaming, In-Book Search & Dictionary (server-side entitlement checked)
    Route::get('/books/{slug}/chapters', [ReaderChapterController::class, 'toc'])
        ->middleware('reader.headers')
        ->name('api.v1.chapters.toc');

    Route::get('/books/{slug}/chapters/{chapter}', [ReaderChapterController::class, 'show'])
        ->middleware(['throttle:chapters', 'reader.headers'])
        ->name('api.v1.chapters.show');

    Route::get('/books/{slug}/chapters/{chapter}/stream', [ReaderChapterController::class, 'streamSigned'])
        ->middleware(['signed', 'throttle:chapters', 'reader.headers'])
        ->name('api.v1.chapters.stream');

    Route::get('/books/{slug}/pdf', [ReaderChapterController::class, 'pdfMeta'])
        ->middleware(['throttle:chapters', 'reader.headers'])
        ->name('api.v1.books.pdf.meta');

    Route::get('/books/{slug}/pdf/stream', [ReaderChapterController::class, 'streamPdf'])
        ->middleware(['signed', 'throttle:chapters', 'reader.headers'])
        ->name('api.v1.books.pdf.stream');

    Route::get('/books/{slug}/download-free', [OfflineDownloadController::class, 'downloadFree'])
        ->middleware('throttle:downloads')
        ->name('api.v1.books.download_free');

    Route::get('/offline-downloads/{offlineDownload}/file', [OfflineDownloadController::class, 'downloadSigned'])
        ->middleware(['signed', 'throttle:downloads', 'reader.headers'])
        ->name('api.v1.offline_downloads.file');

    // Audiobook chapters & signed streaming (raw audio_path never exposed)
    Route::get('/books/{slug}/audiobook/chapters', [AudiobookController::class, 'chapters'])
        ->middleware('reader.headers')
        ->name('api.v1.audiobook.chapters');

    Route::get('/books/{slug}/audiobook/chapters/{chapter}/stream', [AudiobookController::class, 'streamChapter'])
        ->middleware(['signed', 'throttle:chapters', 'reader.headers'])
        ->name('api.v1.audiobook.stream');

    // Local dev/CI signed PUT endpoint mirroring Cloudflare R2 presigned PUT contract
    Route::put('/uploads/r2-local/{token}', [LocalPresignedUploadController::class, 'put'])
        ->middleware(['signed', 'throttle:downloads'])
        ->name('api.v1.r2_local.presigned_put');

    Route::get('/books/{slug}/search', [ReaderChapterController::class, 'search'])
        ->middleware(['throttle:20,1', 'reader.headers'])
        ->name('api.v1.books.inbook_search');

    Route::get('/dictionary', [DictionaryController::class, 'lookup'])
        ->middleware('throttle:60,1')
        ->name('api.v1.dictionary.lookup');

    // Signature-verified Payment Gateway Webhook (SSLCommerz Phase 2 stub)
    Route::post('/webhooks/payments/{driver}', [PaymentWebhookController::class, 'handle'])
        ->middleware('throttle:payments')
        ->name('api.v1.webhooks.payments');

    // Meta Facebook Messenger & WhatsApp Cloud API AI Assistant Webhooks
    Route::prefix('webhooks')->middleware('throttle:120,1')->group(function (): void {
        Route::get('/messenger', [MessengerWebhookController::class, 'verify'])
            ->name('api.v1.webhooks.messenger.verify');
        Route::post('/messenger', [MessengerWebhookController::class, 'handle'])
            ->middleware('meta.webhook')
            ->name('api.v1.webhooks.messenger.handle');

        Route::get('/whatsapp', [WhatsAppWebhookController::class, 'verify'])
            ->name('api.v1.webhooks.whatsapp.verify');
        Route::post('/whatsapp', [WhatsAppWebhookController::class, 'handle'])
            ->middleware('meta.webhook')
            ->name('api.v1.webhooks.whatsapp.handle');

        Route::get('/instagram', [InstagramWebhookController::class, 'verify'])
            ->name('api.v1.webhooks.instagram.verify');
        Route::post('/instagram', [InstagramWebhookController::class, 'handle'])
            ->middleware('meta.webhook')
            ->name('api.v1.webhooks.instagram.handle');

        Route::post('/telegram', [TelegramWebhookController::class, 'handle'])
            ->middleware('throttle:60,1')
            ->name('api.v1.webhooks.telegram.handle');
    });

    // Private Android SMS OTP & bKash/Nagad Payment Verification Gateway (HMAC-SHA256 authenticated)
    Route::prefix('gateway')
        ->middleware('gateway.hmac')
        ->group(function (): void {
            Route::get('/ping', [SmsGatewayController::class, 'ping'])
                ->name('api.v1.gateway.ping');

            Route::post('/heartbeat', [SmsGatewayController::class, 'heartbeat'])
                ->name('api.v1.gateway.heartbeat');

            Route::get('/sms/pending', [SmsGatewayController::class, 'pendingSms'])
                ->name('api.v1.gateway.sms.pending');

            Route::post('/sms/{sms}/status', [SmsGatewayController::class, 'reportSmsStatus'])
                ->name('api.v1.gateway.sms.status');

            Route::post('/payments/sms-webhook', [SmsGatewayController::class, 'mfsWebhook'])
                ->name('api.v1.gateway.payments.sms_webhook');
        });

    Route::prefix('auth')->group(function (): void {
        Route::post('/otp', [AuthController::class, 'requestOtp'])
            ->middleware('throttle:otp')
            ->name('api.v1.auth.otp');

        Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
            ->middleware('throttle:otp-verify')
            ->name('api.v1.auth.otp.verify');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:auth')
            ->name('api.v1.auth.login');

        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:auth')
            ->name('api.v1.auth.register');

        Route::post('/forgot-password', [PasswordResetApiController::class, 'forgot'])
            ->middleware('throttle:auth')
            ->name('api.v1.auth.forgot_password');

        Route::post('/reset-password', [PasswordResetApiController::class, 'reset'])
            ->middleware('throttle:auth')
            ->name('api.v1.auth.reset_password');
    });

    Route::middleware(['auth:sanctum', 'account.active', 'device.header'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');

        Route::post('/email/verify-code', [EmailVerificationController::class, 'verifyCodeApi'])
            ->middleware('throttle:email-otp-verify')
            ->name('api.v1.email.verify_code');

        Route::post('/email/resend', [EmailVerificationController::class, 'resendApi'])
            ->middleware('throttle:email-otp')
            ->name('api.v1.email.resend');

        Route::post('/phone/otp', [PhoneVerificationController::class, 'requestOtpApi'])
            ->middleware('throttle:otp')
            ->name('api.v1.phone.otp');

        Route::post('/phone/verify', [PhoneVerificationController::class, 'verifyOtpApi'])
            ->middleware('throttle:otp-verify')
            ->name('api.v1.phone.verify');

        Route::get('/me', [MeController::class, 'show'])->name('api.v1.me');

        Route::patch('/me', [AccountProfileController::class, 'updateApi'])
            ->name('api.v1.me.update');

        Route::delete('/me', [AccountProfileController::class, 'destroyApi'])
            ->name('api.v1.me.destroy');

        Route::put('/me/password', [AccountProfileController::class, 'updatePasswordApi'])
            ->middleware('throttle:auth')
            ->name('api.v1.me.password');

        Route::get('/me/library', [BillingController::class, 'myLibrary'])
            ->name('api.v1.me.library');

        Route::post('/reader-session', [ReaderSessionController::class, 'store'])
            ->middleware('throttle:reader-session')
            ->name('api.v1.reader_session.store');

        Route::get('/me/devices', [DeviceController::class, 'index'])
            ->name('api.v1.me.devices.index');

        Route::post('/me/devices/fcm-token', [DeviceController::class, 'updateFcmToken'])
            ->name('api.v1.me.devices.fcm_token');

        Route::delete('/me/devices/{device}', [DeviceController::class, 'destroy'])
            ->name('api.v1.me.devices.destroy');

        Route::get('/support/tickets', [SupportWebController::class, 'listApi'])
            ->name('api.v1.support.tickets.index');

        Route::get('/support/tickets/{ticket}', [SupportWebController::class, 'showApi'])
            ->name('api.v1.support.tickets.show');

        Route::post('/support/tickets', [SupportWebController::class, 'storeApi'])
            ->middleware('throttle:auth')
            ->name('api.v1.support.tickets.store');

        Route::post('/support/tickets/{ticket}/reply', [SupportWebController::class, 'replyApi'])
            ->middleware('throttle:auth')
            ->name('api.v1.support.tickets.reply');

        Route::post('/reports', [ReportController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('api.v1.reports.store');

        Route::get('/author/application', [AuthorApplicationController::class, 'show'])
            ->name('api.v1.author.application');

        Route::post('/author/apply', [AuthorApplicationController::class, 'store'])
            ->name('api.v1.author.apply');

        // Reader Sync API (CFI reading progress, bookmarks, 4-color highlights & notes)
        Route::get('/reading-progress/{slug}', [ReaderSyncController::class, 'showProgress'])
            ->name('api.v1.reading-progress.show');

        Route::post('/reading-progress', [ReaderSyncController::class, 'upsertProgress'])
            ->name('api.v1.reading-progress.upsert');

        Route::get('/bookmarks', [ReaderSyncController::class, 'listBookmarks'])
            ->name('api.v1.bookmarks.index');

        Route::post('/bookmarks', [ReaderSyncController::class, 'storeBookmark'])
            ->name('api.v1.bookmarks.store');

        Route::delete('/bookmarks/{bookmark}', [ReaderSyncController::class, 'destroyBookmark'])
            ->name('api.v1.bookmarks.destroy');

        Route::get('/highlights', [ReaderSyncController::class, 'listHighlights'])
            ->name('api.v1.highlights.index');

        Route::post('/highlights', [ReaderSyncController::class, 'storeHighlight'])
            ->name('api.v1.highlights.store');

        Route::patch('/highlights/{highlight}', [ReaderSyncController::class, 'updateHighlight'])
            ->name('api.v1.highlights.update');

        Route::delete('/highlights/{highlight}', [ReaderSyncController::class, 'destroyHighlight'])
            ->name('api.v1.highlights.destroy');

        Route::get('/notes', [ReaderSyncController::class, 'notes'])
            ->name('api.v1.notes.index');

        // Offline Watermarked EPUB Downloads (tracked like pdf_downloads, 3-device enforced, rate-limited)
        Route::get('/offline-downloads', [OfflineDownloadController::class, 'index'])
            ->name('api.v1.offline_downloads.index');

        Route::post('/books/{slug}/offline-download', [OfflineDownloadController::class, 'requestDownload'])
            ->middleware(['throttle:downloads', 'reader.headers'])
            ->name('api.v1.books.offline_download');

        // Money Flow API: Checkout, Manual TrxID, Account Balance, Gifts, Premium Subscriptions & Invoices
        Route::get('/orders', [BillingController::class, 'listOrders'])
            ->name('api.v1.orders.index');

        Route::get('/orders/{order}', [BillingController::class, 'showOrder'])
            ->name('api.v1.orders.show');

        Route::post('/orders', [BillingController::class, 'createOrder'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.orders.store');

        Route::post('/orders/{order}/fix-trx', [BillingController::class, 'fixTrx'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.orders.fix_trx');

        Route::post('/payments/manual', [BillingController::class, 'submitManualPayment'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.payments.manual');

        Route::post('/orders/{order}/pay-wallet', [BillingController::class, 'payWithWallet'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.orders.pay-wallet');

        Route::get('/orders/{order}/invoice', [BillingController::class, 'invoice'])
            ->name('api.v1.orders.invoice');

        Route::post('/books/{slug}/gift', [BillingController::class, 'giftBook'])
            ->middleware(['feature:gifts', 'verified.purchase', 'throttle:payments'])
            ->name('api.v1.books.gift');

        Route::get('/gifts', [BillingController::class, 'giftHistory'])
            ->middleware('feature:gifts')
            ->name('api.v1.gifts.index');

        Route::post('/gifts/redeem', [BillingController::class, 'redeemGift'])
            ->middleware(['feature:gifts', 'throttle:payments'])
            ->name('api.v1.gifts.redeem');

        Route::post('/coupons/validate', [BillingController::class, 'validateCoupon'])
            ->middleware(['feature:coupons_v2', 'throttle:payments'])
            ->name('api.v1.coupons.validate');

        // Print-on-Demand (bd_pod) & Licensed Watermarked Print-Ready PDF (print_pdf)
        Route::get('/print-orders', [PrintController::class, 'index'])
            ->name('api.v1.print_orders.index');

        Route::post('/books/{slug}/print-order', [PrintController::class, 'createPodOrder'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.books.print_order');

        Route::post('/books/{slug}/print-pdf', [PrintController::class, 'createPrintPdfOrder'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.books.print_pdf');

        Route::get('/print-pdfs/{pdfDownload}/download', [PrintController::class, 'downloadPdf'])
            ->middleware('throttle:downloads')
            ->name('api.v1.print_pdfs.download');

        // Engagement & Growth APIs (feature-flagged)
        Route::middleware('feature:wishlist_collections')->group(function (): void {
            Route::get('/wishlist', [EngagementController::class, 'listWishlist'])->name('api.v1.wishlist.index');
            Route::post('/wishlist/toggle', [EngagementController::class, 'toggleWishlist'])->name('api.v1.wishlist.toggle');
            Route::get('/collections', [EngagementController::class, 'listCollections'])->name('api.v1.collections.index');
            Route::post('/collections', [EngagementController::class, 'storeCollection'])->name('api.v1.collections.store');
            Route::patch('/collections/{collection}', [EngagementController::class, 'updateCollection'])->name('api.v1.collections.update');
            Route::delete('/collections/{collection}', [EngagementController::class, 'destroyCollection'])->name('api.v1.collections.destroy');
            Route::post('/collections/{collection}/books', [EngagementController::class, 'addCollectionBook'])->name('api.v1.collections.books.store');
            Route::patch('/collections/{collection}/reorder', [EngagementController::class, 'reorderCollection'])->name('api.v1.collections.reorder');
            Route::delete('/collections/{collection}/books/{book}', [EngagementController::class, 'removeCollectionBook'])->name('api.v1.collections.books.destroy');
        });

        Route::middleware('feature:reviews')->group(function (): void {
            Route::post('/books/{slug}/reviews', [EngagementController::class, 'storeReview'])->name('api.v1.books.reviews.store');
            Route::post('/reviews/{review}/reply', [EngagementController::class, 'replyReview'])->name('api.v1.reviews.reply');
        });

        Route::middleware('feature:reading_insights')->group(function (): void {
            Route::get('/reading-stats', [EngagementController::class, 'readingStats'])->name('api.v1.reading_stats.show');
            Route::put('/reading-goals', [EngagementController::class, 'updateGoal'])->name('api.v1.reading_goals.update');
            Route::get('/for-you', [EngagementController::class, 'forYou'])->name('api.v1.for_you');
            Route::get('/vocabulary', [EngagementController::class, 'listVocabulary'])->name('api.v1.vocabulary.index');
            Route::post('/vocabulary', [EngagementController::class, 'storeVocabulary'])->name('api.v1.vocabulary.store');
            Route::get('/vocabulary/quiz', [EngagementController::class, 'quizFlashcards'])->name('api.v1.vocabulary.quiz');
            Route::post('/vocabulary/{entry}/review', [EngagementController::class, 'reviewFlashcard'])->name('api.v1.vocabulary.review');
            Route::delete('/vocabulary/{entry}', [EngagementController::class, 'destroyVocabulary'])->name('api.v1.vocabulary.destroy');
        });

        Route::get('/referrals', [EngagementController::class, 'referralDashboard'])
            ->middleware('feature:referrals')
            ->name('api.v1.referrals.index');

        Route::middleware('feature:notifications')->group(function (): void {
            Route::get('/notifications', [EngagementController::class, 'listNotifications'])->name('api.v1.notifications.index');
            Route::post('/notifications/{id}/read', [EngagementController::class, 'markNotificationRead'])->name('api.v1.notifications.read');
            Route::post('/notifications/read-all', [EngagementController::class, 'markAllNotificationsRead'])->name('api.v1.notifications.read_all');
        });

        Route::post('/highlights/{highlight}/quote-card', [EngagementController::class, 'createQuoteCard'])
            ->middleware('feature:quote_cards')
            ->name('api.v1.highlights.quote_card');

        Route::post('/authors/{slug}/follow', [EngagementController::class, 'toggleAuthorFollow'])->name('api.v1.authors.follow');
        Route::get('/me/following', [EngagementController::class, 'listFollowing'])->name('api.v1.me.following');

        Route::middleware('feature:reading_circles')->group(function (): void {
            Route::post('/clubs', [EngagementController::class, 'createClub'])->name('api.v1.clubs.store');
            Route::post('/clubs/{slug}/join', [EngagementController::class, 'joinClub'])->name('api.v1.clubs.join');
            Route::delete('/clubs/{slug}/leave', [EngagementController::class, 'leaveClub'])->name('api.v1.clubs.leave');
            Route::post('/clubs/{slug}/posts', [EngagementController::class, 'createClubPost'])->name('api.v1.clubs.posts.store');
            Route::patch('/clubs/{slug}/posts/{post}/moderate', [EngagementController::class, 'moderateClubPost'])->name('api.v1.clubs.posts.moderate');
        });

        Route::get('/wallet', [BillingController::class, 'wallet'])
            ->name('api.v1.wallet.show');

        Route::post('/wallet/topup', [BillingController::class, 'walletTopup'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.wallet.topup');

        Route::get('/subscriptions', [BillingController::class, 'subscriptionStatus'])
            ->name('api.v1.subscriptions.index');

        Route::post('/subscriptions', [BillingController::class, 'createSubscription'])
            ->middleware(['verified.purchase', 'throttle:payments'])
            ->name('api.v1.subscriptions.store');

        Route::patch('/subscriptions/auto-renew', [BillingController::class, 'toggleAutoRenew'])
            ->middleware('throttle:payments')
            ->name('api.v1.subscriptions.auto_renew');

        Route::post('/subscriptions/cancel', [BillingController::class, 'cancelSubscription'])
            ->middleware('throttle:payments')
            ->name('api.v1.subscriptions.cancel');

        // Audiobook Playback Position Sync (idempotent upsert, mirrors reading-progress)
        Route::get('/audiobook-progress/{slug}', [AudiobookController::class, 'showProgress'])
            ->name('api.v1.audiobook-progress.show');

        Route::post('/audiobook-progress', [AudiobookController::class, 'upsertProgress'])
            ->name('api.v1.audiobook-progress.upsert');

        // Author Studio API (strictly approved `author` add-on role only)
        Route::prefix('author')
            ->middleware('author.approved')
            ->group(function (): void {
                Route::get('/dashboard', [AuthorStudioController::class, 'dashboard'])
                    ->name('api.v1.author.dashboard');

                Route::get('/books', [AuthorStudioController::class, 'listBooks'])
                    ->name('api.v1.author.books.index');

                Route::post('/books', [AuthorStudioController::class, 'storeBook'])
                    ->name('api.v1.author.books.store');

                Route::put('/books/{book}', [AuthorStudioController::class, 'updateBook'])
                    ->name('api.v1.author.books.update');

                Route::post('/books/{book}/submit', [AuthorStudioController::class, 'submitBookForReview'])
                    ->name('api.v1.author.books.submit');

                Route::post('/books/{book}/presign-upload', [AuthorStudioController::class, 'presignUpload'])
                    ->middleware('throttle:downloads')
                    ->name('api.v1.author.books.presign');

                Route::post('/books/{book}/confirm-upload', [AuthorStudioController::class, 'confirmUpload'])
                    ->middleware('throttle:downloads')
                    ->name('api.v1.author.books.confirm');

                Route::get('/earnings', [AuthorStudioController::class, 'earnings'])
                    ->name('api.v1.author.earnings');

                Route::get('/reading-shares', [AuthorStudioController::class, 'readingShares'])
                    ->name('api.v1.author.reading_shares');

                Route::get('/payouts', [AuthorStudioController::class, 'payouts'])
                    ->name('api.v1.author.payouts.index');

                Route::post('/payouts', [AuthorStudioController::class, 'requestPayout'])
                    ->middleware('throttle:payments')
                    ->name('api.v1.author.payouts.store');

                Route::get('/payouts/{payout}/statement', [AuthorStudioController::class, 'payoutStatement'])
                    ->name('api.v1.author.payouts.statement');

                Route::get('/promotions', [AuthorStudioController::class, 'listPromotions'])
                    ->name('api.v1.author.promotions.index');

                Route::post('/books/{book}/promotions', [AuthorStudioController::class, 'createPromotion'])
                    ->name('api.v1.author.promotions.store');

                Route::post('/promotions/{promotion}/cancel', [AuthorStudioController::class, 'cancelPromotion'])
                    ->name('api.v1.author.promotions.cancel');
            });
    });
});
