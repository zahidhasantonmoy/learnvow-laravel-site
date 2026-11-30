<?php

namespace App\Jobs;

use App\Models\PdfDownload;
use App\Services\PrintService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateWatermarkedPrintPdfJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $pdfDownloadId,
    ) {}

    public function handle(PrintService $printService): void
    {
        $download = PdfDownload::query()->find($this->pdfDownloadId);
        if ($download === null || $download->revoked_at !== null) {
            return;
        }

        $printService->generateWatermarkedPrintPdf($download);
    }
}
