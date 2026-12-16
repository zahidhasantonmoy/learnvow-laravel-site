<?php

namespace App\Filament\PrintPartner\Resources\CompletedPrintOrderResource\Pages;

use App\Filament\PrintPartner\Resources\CompletedPrintOrderResource;
use App\Filament\PrintPartner\Widgets\CompletedPrintStatsWidget;
use Filament\Resources\Pages\ListRecords;

class ListCompletedPrintOrders extends ListRecords
{
    protected static string $resource = CompletedPrintOrderResource::class;

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            CompletedPrintStatsWidget::class,
        ];
    }
}
