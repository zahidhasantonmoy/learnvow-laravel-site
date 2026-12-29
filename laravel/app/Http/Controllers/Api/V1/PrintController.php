<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\PdfDownload;
use App\Models\PrintOrder;
use App\Services\PrintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PrintController extends Controller
{
    public function __construct(
        private readonly PrintService $print,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = PrintOrder::query()
            ->where('user_id', $request->user()->id)
            ->with(['order:id,order_number,status', 'book:id,title,slug', 'pdfDownloads'])
            ->latest('id')
            ->get()
            ->each(fn (PrintOrder $po) => $po->makeHidden([
                'partner_cost_poisha',
                'author_share_poisha',
                'platform_share_poisha',
            ]));

        return response()->json(['data' => $orders]);
    }

    public function createPodOrder(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->published()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'shipping_name' => ['required', 'string', 'max:120'],
            'shipping_phone' => ['required', 'string', 'max:32'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'shipping_city' => ['required', 'string', 'max:80'],
            'payment_method' => ['required', 'in:cod,manual'],
            'provider' => ['required_if:payment_method,manual', 'nullable', 'in:bkash,nagad'],
            'trx_id' => ['required_if:payment_method,manual', 'nullable', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $printOrder = $this->print->createBdPodOrder(
            buyer: $request->user(),
            book: $book,
            input: $validated,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => $printOrder,
            'breakdown' => [
                'print_cost_poisha' => $printOrder->partner_cost_poisha,
                'shipping_poisha' => $printOrder->shipping_poisha,
                'author_share_poisha' => $printOrder->author_share_poisha,
                'platform_share_poisha' => $printOrder->platform_share_poisha,
                'total_poisha' => $printOrder->total_poisha,
            ],
        ], 201);
    }

    public function createPrintPdfOrder(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->published()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'payment_method' => ['required', 'in:manual,wallet'],
            'provider' => ['required_if:payment_method,manual', 'nullable', 'in:bkash,nagad'],
            'trx_id' => ['required_if:payment_method,manual', 'nullable', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $result = $this->print->createPrintPdfOrder(
            buyer: $request->user(),
            book: $book,
            input: $validated,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'order' => $result['order'],
            'print_order' => $result['print_order'],
            'pdf_download' => $result['pdf_download'],
        ], 201);
    }

    public function downloadPdf(Request $request, PdfDownload $pdfDownload): Response
    {
        return $this->print->streamLicensedPdf(
            download: $pdfDownload,
            user: $request->user(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );
    }
}
