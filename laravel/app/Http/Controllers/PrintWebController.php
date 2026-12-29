<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\PdfDownload;
use App\Models\PrintOrder;
use App\Services\PrintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PrintWebController extends Controller
{
    public function __construct(
        private readonly PrintService $print,
    ) {}

    public function show(Request $request, string $slug): View
    {
        $book = Book::query()
            ->published()
            ->where('slug', $slug)
            ->with(['author', 'printEditions'])
            ->firstOrFail();

        abort_unless($book->bd_pod || $book->print_pdf, 404);

        $city = (string) $request->query('city', 'Dhaka');
        $qty = max(1, min(20, (int) $request->query('quantity', 1)));

        return view('print.checkout', [
            'book' => $book,
            'bdPod' => $book->bd_pod ? $this->print->calculateBdPodBreakdown($book, $qty, $city) : null,
            'printPdf' => $book->print_pdf ? $this->print->calculatePrintPdfBreakdown($book) : null,
            'balancePoisha' => $request->user()->walletBalancePoisha(),
            'manualAccounts' => app(\App\Services\AdminOperationsService::class)->manualAccounts(),
            'noIndex' => true,
        ]);
    }

    public function storePodOrder(Request $request, string $slug): RedirectResponse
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

        $this->print->createBdPodOrder(
            buyer: $request->user(),
            book: $book,
            input: $validated,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('print_orders.index')
            ->with('status', __('launch.print.order_placed_flash'));
    }

    public function storePrintPdfOrder(Request $request, string $slug): RedirectResponse
    {
        $book = Book::query()->published()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'payment_method' => ['required', 'in:manual,wallet'],
            'provider' => ['required_if:payment_method,manual', 'nullable', 'in:bkash,nagad'],
            'trx_id' => ['required_if:payment_method,manual', 'nullable', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $this->print->createPrintPdfOrder(
            buyer: $request->user(),
            book: $book,
            input: $validated,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('print_orders.index')
            ->with('status', __('launch.print.pdf_ordered_flash'));
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $printOrders = PrintOrder::query()
            ->where('user_id', $user->id)
            ->with(['order', 'book:id,title,slug', 'pdfDownloads'])
            ->latest('id')
            ->get();

        $pdfDownloads = PdfDownload::query()
            ->where('user_id', $user->id)
            ->with(['book:id,title,slug', 'order:id,order_number,status'])
            ->latest('id')
            ->get();

        return view('print.orders', [
            'printOrders' => $printOrders,
            'pdfDownloads' => $pdfDownloads,
            'noIndex' => true,
        ]);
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
