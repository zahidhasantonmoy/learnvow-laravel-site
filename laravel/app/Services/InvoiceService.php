<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class InvoiceService
{
    public function renderPdfBinary(Order $order): string
    {
        $order->loadMissing(['user', 'items', 'payments', 'giftCode']);

        return Pdf::loadView('billing.invoice-pdf', [
            'order' => $order,
            'payment' => $order->payments->sortByDesc('id')->first(),
        ])->setPaper('a4')->output();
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
