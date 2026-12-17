<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Response;

class InvoiceService
{
    public function __construct(
        private readonly ?PdfGeneratorService $pdf = null,
    ) {}

    public function renderPdfBinary(Order $order): string
    {
        $order->loadMissing(['user', 'items', 'payments', 'giftCode']);

        return ($this->pdf ?? app(PdfGeneratorService::class))->renderView('billing.invoice-pdf', [
            'order' => $order,
            'payment' => $order->payments->sortByDesc('id')->first(),
        ], [
            'margin_top' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
            'margin_right' => 14,
        ]);
    }

    public function downloadResponse(Order $order): Response
    {
        $binary = $this->renderPdfBinary($order);
        $filename = 'LearnVow-Invoice-'.$order->order_number.'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
}
