<?php

namespace App\Jobs;

use App\Models\QuoteCard;
use App\Services\QuoteCardService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateQuoteCardJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $quoteCardId,
    ) {}

    public function handle(QuoteCardService $service): void
    {
        $card = QuoteCard::query()->find($this->quoteCardId);
        if ($card === null) {
            return;
        }

        $service->renderCardImage($card);
    }
}
