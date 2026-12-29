<?php

namespace App\Services;

use App\Jobs\GenerateWatermarkedPrintPdfJob;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PdfDownload;
use App\Models\PrintEdition;
use App\Models\PrintOrder;
use App\Models\User;
use App\Notifications\LearnVowNotification;
use App\Support\FeatureFlag;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Authoritative service for LearnVow Print flows (integer poisha math only):
 *  (a) bd_pod    — Local Bangladesh Print-on-Demand (transparent cost + shipping + author + platform shares; manual TrxID or COD)
 *  (b) print_pdf — Licensed watermarked print-ready PDF (higher price, queued page-numbered PDF with buyer name + order # on every page, tracked in pdf_downloads)
 *  (c) intl_pod  — Exists in schema, hidden/disabled in UI until international launch.
 */
class PrintService
{
    public const SHIPPING_DHAKA_POISHA = 6000;     // ৳60

    public const SHIPPING_OUTSIDE_POISHA = 11000;  // ৳110

    public const DEFAULT_PRINT_PDF_MAX_DOWNLOADS = 3;

    public function __construct(
        private readonly BillingService $billing,
        private readonly ReaderService $reader,
    ) {}

    public function getActiveEdition(Book $book, string $editionType): ?PrintEdition
    {
        return PrintEdition::query()
            ->where('book_id', $book->id)
            ->where('edition_type', $editionType)
            ->where('is_active', true)
            ->latest('id')
            ->first();
    }

    /**
     * Transparent bd_pod breakdown in integer poisha:
     * print_cost + shipping + author_share + platform_share === total_poisha
     *
     * @return array<string, mixed>
     */
    public function calculateBdPodBreakdown(
        Book $book,
        int $quantity = 1,
        string $city = 'Dhaka',
        ?PrintEdition $edition = null,
    ): array {
        $qty = max(1, min(20, $quantity));
        $edition ??= $this->getActiveEdition($book, 'bd_pod');
        $book->loadMissing('author');

        $pages = (int) ($edition?->page_count ?: $book->page_count ?: 180);
        $unitPrintCost = max(10000, min(60000, $pages * 65)); // ~৳0.65/page, min ৳100

        $defaultUnitPrice = max($unitPrintCost + 10000, ((int) $book->price_bdt) + $unitPrintCost);
        $unitPrice = (int) ($edition?->price_poisha ?: $defaultUnitPrice);
        if ($unitPrice < $unitPrintCost) {
            $unitPrintCost = intdiv($unitPrice * 60, 100);
        }

        $printCostPoisha = $unitPrintCost * $qty;
        $retailSubtotalPoisha = $unitPrice * $qty;
        $cleanCity = trim($city);
        $shippingPoisha = (stripos($cleanCity, 'dhaka') !== false || str_contains($cleanCity, 'ঢাকা'))
            ? self::SHIPPING_DHAKA_POISHA
            : self::SHIPPING_OUTSIDE_POISHA;

        $netMarginPoisha = max(0, $retailSubtotalPoisha - $printCostPoisha);
        $authorSharePct = (int) ($book->author?->revenue_share_pct ?? config('learnvow.money.author_share_pct', 80));
        $authorSharePoisha = intdiv($netMarginPoisha * $authorSharePct, 100);
        $platformSharePoisha = $netMarginPoisha - $authorSharePoisha;
        $totalPoisha = $printCostPoisha + $shippingPoisha + $authorSharePoisha + $platformSharePoisha;

        return [
            'edition_id' => $edition?->id,
            'specs' => [
                'trim_size' => $edition?->trim_size ?: '5.5 x 8.5 in (Demy)',
                'paper_type' => $edition?->paper_type ?: '80gsm Cream Offset',
                'binding' => $edition?->binding ?: 'Paperback (Perfect Bound)',
                'page_count' => $pages,
            ],
            'quantity' => $qty,
            'unit_price_poisha' => $unitPrice,
            'print_cost_poisha' => $printCostPoisha,
            'shipping_poisha' => $shippingPoisha,
            'author_share_pct' => $authorSharePct,
            'author_share_poisha' => $authorSharePoisha,
            'platform_share_poisha' => $platformSharePoisha,
            'total_poisha' => $totalPoisha,
        ];
    }

    /**
     * Licensed watermarked print-ready PDF pricing (higher price than standard ebook).
     *
     * @return array<string, mixed>
     */
    public function calculatePrintPdfBreakdown(Book $book, ?PrintEdition $edition = null): array
    {
        $edition ??= $this->getActiveEdition($book, 'print_pdf');
        $book->loadMissing('author');

        $baseEbook = max(10000, (int) $book->price_bdt);
        $pricePoisha = (int) ($edition?->price_poisha ?: max($baseEbook * 2, 30000));
        $authorSharePct = (int) ($book->author?->revenue_share_pct ?? config('learnvow.money.author_share_pct', 80));
        $split = OrderItem::splitPoisha($pricePoisha, 0, $authorSharePct);

        return [
            'edition_id' => $edition?->id,
            'specs' => [
                'trim_size' => $edition?->trim_size ?: 'A4 / Letter Print-Ready PDF',
                'paper_type' => 'Self-Print Licensed PDF (300 DPI)',
                'binding' => 'Personal Use Only — Watermarked Every Page',
                'page_count' => (int) ($edition?->page_count ?: $book->page_count ?: 180),
            ],
            'price_poisha' => $pricePoisha,
            'author_share_pct' => $authorSharePct,
            'author_share_poisha' => $split['author_share'],
            'platform_share_poisha' => $split['platform_share'],
            'max_downloads' => self::DEFAULT_PRINT_PDF_MAX_DOWNLOADS,
        ];
    }

    /**
     * Place a local Bangladesh POD order (manual TrxID or Cash on Delivery).
     *
     * @param  array<string, mixed>  $input
     */
    public function createBdPodOrder(
        User $buyer,
        Book $book,
        array $input,
        ?string $ip = null,
        ?string $userAgent = null,
    ): PrintOrder {
        if ($buyer->isBlocked() || $book->status !== 'published' || ! $book->bd_pod || $book->isAuthorSuspended()) {
            throw new AuthorizationException('Local print-on-demand is not available for this book.');
        }

        $paymentMethod = (string) ($input['payment_method'] ?? 'cod');
        if (! in_array($paymentMethod, ['manual', 'cod'], true)) {
            throw ValidationException::withMessages(['payment_method' => 'Choose bKash/Nagad manual transfer or Cash on Delivery (COD).']);
        }

        $quantity = max(1, min(20, (int) ($input['quantity'] ?? 1)));
        $shippingCity = trim((string) ($input['shipping_city'] ?? 'Dhaka'));
        $breakdown = $this->calculateBdPodBreakdown($book, $quantity, $shippingCity);

        return DB::transaction(function () use ($buyer, $book, $input, $paymentMethod, $quantity, $shippingCity, $breakdown, $ip, $userAgent): PrintOrder {
            $order = Order::query()->create([
                'order_number' => $this->billing->generateOrderNumber(),
                'user_id' => $buyer->id,
                'type' => 'print',
                'subtotal_poisha' => $breakdown['total_poisha'],
                'discount_poisha' => 0,
                'fee_poisha' => 0,
                'total_poisha' => $breakdown['total_poisha'],
                'currency' => (string) config('learnvow.money.currency', 'BDT'),
                'status' => $paymentMethod === 'cod' ? 'cod_confirmed' : 'pending',
                'notes' => "BD POD ({$paymentMethod}) x{$quantity}",
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'book_id' => $book->id,
                'item_type' => 'bd_pod',
                'title_snapshot' => $book->title.' (Printed Paperback)',
                'quantity' => $quantity,
                'unit_price_poisha' => $breakdown['unit_price_poisha'],
                'gross_poisha' => $breakdown['total_poisha'],
                'fee_poisha' => $breakdown['print_cost_poisha'] + $breakdown['shipping_poisha'],
                'net_poisha' => $breakdown['author_share_poisha'] + $breakdown['platform_share_poisha'],
                'author_share_pct' => $breakdown['author_share_pct'],
                'author_share' => $breakdown['author_share_poisha'],
                'platform_share' => $breakdown['platform_share_poisha'],
            ]);

            $printOrder = PrintOrder::query()->create([
                'order_id' => $order->id,
                'user_id' => $buyer->id,
                'book_id' => $book->id,
                'print_edition_id' => $breakdown['edition_id'],
                'type' => 'bd_pod',
                'payment_method' => $paymentMethod,
                'status' => 'pending',
                'quantity' => $quantity,
                'unit_price_poisha' => $breakdown['unit_price_poisha'],
                'shipping_poisha' => $breakdown['shipping_poisha'],
                'total_poisha' => $breakdown['total_poisha'],
                'partner_cost_poisha' => $breakdown['print_cost_poisha'],
                'author_share_poisha' => $breakdown['author_share_poisha'],
                'platform_share_poisha' => $breakdown['platform_share_poisha'],
                'shipping_name' => trim((string) $input['shipping_name']),
                'shipping_phone' => trim((string) $input['shipping_phone']),
                'shipping_address' => trim((string) $input['shipping_address']),
                'shipping_city' => $shippingCity,
                'shipping_country' => 'BD',
            ]);

            if ($paymentMethod === 'manual') {
                $this->billing->submitManualPayment(
                    order: $order,
                    user: $buyer,
                    provider: (string) ($input['provider'] ?? 'bkash'),
                    trxId: (string) ($input['trx_id'] ?? ''),
                    amountPoisha: (int) ($input['amount_poisha'] ?? $breakdown['total_poisha']),
                    senderNumber: $input['sender_number'] ?? null,
                    ip: $ip,
                    userAgent: $userAgent,
                );
            } else {
                Payment::query()->create([
                    'order_id' => $order->id,
                    'user_id' => $buyer->id,
                    'method' => 'cod',
                    'provider' => 'cod',
                    'trx_id' => null,
                    'amount_poisha' => $breakdown['total_poisha'],
                    'fee_poisha' => 0,
                    'currency' => 'BDT',
                    'status' => 'pending',
                    'verification_note' => 'Cash on Delivery (collect upon delivery)',
                ]);
            }

            AuditLog::query()->create([
                'actor_id' => $buyer->id,
                'action' => 'print_order.created',
                'subject_type' => PrintOrder::class,
                'subject_id' => $printOrder->id,
                'before' => null,
                'after' => [
                    'type' => 'bd_pod',
                    'payment_method' => $paymentMethod,
                    'total_poisha' => $breakdown['total_poisha'],
                    'print_cost_poisha' => $breakdown['print_cost_poisha'],
                    'shipping_poisha' => $breakdown['shipping_poisha'],
                    'author_share_poisha' => $breakdown['author_share_poisha'],
                    'platform_share_poisha' => $breakdown['platform_share_poisha'],
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            if (FeatureFlag::enabled('notifications')) {
                $buyer->notify(new LearnVowNotification(
                    event: 'print_order_status',
                    title: "Print Order Placed — {$order->order_number}",
                    body: "Your printed copy of \"{$book->title}\" ({$paymentMethod}) has been queued for our Dhaka print team.",
                    actionUrl: route('print_orders.index'),
                    actionLabel: 'Track Print Order',
                    data: ['print_order_id' => $printOrder->id, 'status' => $printOrder->status],
                ));
            }

            return $printOrder->fresh(['order', 'book']);
        });
    }

    /**
     * Purchase a licensed watermarked print-ready PDF (manual TrxID or Account Balance).
     *
     * @param  array<string, mixed>  $input
     * @return array{order: Order, print_order: PrintOrder, pdf_download: ?PdfDownload}
     */
    public function createPrintPdfOrder(
        User $buyer,
        Book $book,
        array $input,
        ?string $ip = null,
        ?string $userAgent = null,
    ): array {
        if ($buyer->isBlocked() || $book->status !== 'published' || ! $book->print_pdf || $book->isAuthorSuspended()) {
            throw new AuthorizationException('Licensed Print-Ready PDF is not available for this book.');
        }

        $paymentMethod = (string) ($input['payment_method'] ?? 'manual');
        if (! in_array($paymentMethod, ['manual', 'wallet'], true)) {
            throw ValidationException::withMessages(['payment_method' => 'Choose bKash/Nagad manual transfer or Account Balance.']);
        }

        $breakdown = $this->calculatePrintPdfBreakdown($book);

        $created = DB::transaction(function () use ($buyer, $book, $paymentMethod, $breakdown): array {
            $order = Order::query()->create([
                'order_number' => $this->billing->generateOrderNumber(),
                'user_id' => $buyer->id,
                'type' => 'print_pdf',
                'subtotal_poisha' => $breakdown['price_poisha'],
                'discount_poisha' => 0,
                'fee_poisha' => 0,
                'total_poisha' => $breakdown['price_poisha'],
                'currency' => (string) config('learnvow.money.currency', 'BDT'),
                'status' => 'pending',
                'notes' => 'Licensed Watermarked Print-Ready PDF (Personal Use Only)',
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'book_id' => $book->id,
                'item_type' => 'print_pdf',
                'title_snapshot' => $book->title.' (Licensed Print-Ready PDF)',
                'quantity' => 1,
                'unit_price_poisha' => $breakdown['price_poisha'],
                'gross_poisha' => $breakdown['price_poisha'],
                'fee_poisha' => 0,
                'net_poisha' => $breakdown['price_poisha'],
                'author_share_pct' => $breakdown['author_share_pct'],
                'author_share' => $breakdown['author_share_poisha'],
                'platform_share' => $breakdown['platform_share_poisha'],
            ]);

            $printOrder = PrintOrder::query()->create([
                'order_id' => $order->id,
                'user_id' => $buyer->id,
                'book_id' => $book->id,
                'print_edition_id' => $breakdown['edition_id'],
                'type' => 'print_pdf',
                'payment_method' => $paymentMethod,
                'status' => 'pending',
                'quantity' => 1,
                'unit_price_poisha' => $breakdown['price_poisha'],
                'shipping_poisha' => 0,
                'total_poisha' => $breakdown['price_poisha'],
                'partner_cost_poisha' => 0,
                'author_share_poisha' => $breakdown['author_share_poisha'],
                'platform_share_poisha' => $breakdown['platform_share_poisha'],
            ]);

            return ['order' => $order, 'print_order' => $printOrder];
        });

        /** @var Order $order */
        $order = $created['order'];
        /** @var PrintOrder $printOrder */
        $printOrder = $created['print_order'];
        $pdfDownload = null;

        if ($paymentMethod === 'wallet') {
            $this->billing->payOrderWithWallet($order, $buyer, $ip, $userAgent);
            $pdfDownload = PdfDownload::query()->where('order_id', $order->id)->first();
        } else {
            $this->billing->submitManualPayment(
                order: $order,
                user: $buyer,
                provider: (string) ($input['provider'] ?? 'bkash'),
                trxId: (string) ($input['trx_id'] ?? ''),
                amountPoisha: (int) ($input['amount_poisha'] ?? $breakdown['price_poisha']),
                senderNumber: $input['sender_number'] ?? null,
                ip: $ip,
                userAgent: $userAgent,
            );
        }

        return [
            'order' => $order->fresh(),
            'print_order' => $printOrder->fresh(),
            'pdf_download' => $pdfDownload,
        ];
    }

    /**
     * Called once a print_pdf order is paid/approved: creates PdfDownload row and queues PDF generation.
     */
    public function provisionPrintPdfDownload(Order $order): ?PdfDownload
    {
        $printOrder = PrintOrder::query()->where('order_id', $order->id)->first();
        $item = $order->items()->first();
        $bookId = $printOrder?->book_id ?? $item?->book_id;

        if ($bookId === null) {
            return null;
        }

        $download = PdfDownload::query()->firstOrCreate(
            ['order_id' => $order->id],
            [
                'user_id' => $order->user_id,
                'book_id' => $bookId,
                'print_order_id' => $printOrder?->id,
                'watermarked_disk' => 'r2',
                'watermark_token' => 'PDF-'.strtoupper(Str::random(16)),
                'download_count' => 0,
                'max_downloads' => self::DEFAULT_PRINT_PDF_MAX_DOWNLOADS,
            ]
        );

        if ($printOrder !== null) {
            $printOrder->forceFill(['status' => 'delivered', 'delivered_at' => now()])->save();
        }

        GenerateWatermarkedPrintPdfJob::dispatch($download->id);

        return $download->fresh();
    }

    /**
     * Generates a page-numbered, buyer-watermarked PDF and stores it on the private R2 disk.
     */
    public function generateWatermarkedPrintPdf(PdfDownload $download): PdfDownload
    {
        $download->loadMissing(['user', 'book.author', 'book.chapters', 'order']);

        $book = $download->book;
        $buyerName = (string) ($download->user?->name ?? 'LearnVow Buyer');
        $orderNumber = (string) ($download->order?->order_number ?? ('ORDER-'.$download->order_id));
        $authorName = (string) ($book->author?->pen_name_en ?: ($book->author?->pen_name ?? 'LearnVow Author'));

        $chapters = [];
        foreach ($book->chapters()->get() as $ch) {
            $html = $this->reader->loadChapterHtml($ch);
            $chapters[] = [
                'title' => $ch->title_en ?: $ch->title,
                'clean_text' => strip_tags($html, '<p><br><h3><h4><ul><ol><li><blockquote><strong><em>'),
            ];
        }

        $pdfBytes = app(PdfGeneratorService::class)->renderView('print.watermarked-pdf', [
            'book' => $book,
            'buyerName' => $buyerName,
            'orderNumber' => $orderNumber,
            'authorName' => $authorName,
            'watermarkToken' => $download->watermark_token,
            'issuedAt' => now()->toDateTimeString(),
            'chapters' => $chapters,
        ], [
            'margin_top' => 24,
            'margin_bottom' => 26,
            'margin_left' => 18,
            'margin_right' => 18,
            'margin_footer' => 10,
        ]);

        $path = "print-pdfs/{$download->user_id}/{$download->watermark_token}.pdf";
        Storage::disk($download->watermarked_disk ?: 'r2')->put($path, $pdfBytes);

        $download->forceFill([
            'watermarked_path' => $path,
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $download->user_id,
            'action' => 'print_pdf.generated',
            'subject_type' => PdfDownload::class,
            'subject_id' => $download->id,
            'before' => null,
            'after' => [
                'book_id' => $download->book_id,
                'order_id' => $download->order_id,
                'watermark_token' => $download->watermark_token,
                'size_bytes' => strlen($pdfBytes),
            ],
        ]);

        return $download->fresh();
    }

    /**
     * Authenticated, download-limit-enforced streaming of a licensed watermarked PDF.
     */
    public function streamLicensedPdf(
        PdfDownload $download,
        User $user,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Response {
        if ($user->isBlocked() || $download->user_id !== $user->id) {
            throw new AuthorizationException('You are not authorized to download this licensed PDF.');
        }

        if ($download->revoked_at !== null) {
            throw new AuthorizationException('This PDF download license has been revoked.');
        }

        if ((int) $download->download_count >= (int) $download->max_downloads) {
            throw new AuthorizationException(__('launch.print.download_limit_reached'));
        }

        $disk = Storage::disk($download->watermarked_disk ?: 'r2');
        if (! $download->watermarked_path || ! $disk->exists($download->watermarked_path)) {
            $download = $this->generateWatermarkedPrintPdf($download);
        }

        $bytes = (string) $disk->get($download->watermarked_path);

        $download->forceFill([
            'download_count' => ((int) $download->download_count) + 1,
            'last_downloaded_at' => now(),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'print_pdf.downloaded',
            'subject_type' => PdfDownload::class,
            'subject_id' => $download->id,
            'before' => null,
            'after' => [
                'download_count' => $download->download_count,
                'max_downloads' => $download->max_downloads,
                'watermark_token' => $download->watermark_token,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        $slug = $download->book?->slug ?? 'book';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="learnvow-print-'.$slug.'-'.$download->watermark_token.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
}
