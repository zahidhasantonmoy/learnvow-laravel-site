<?php

namespace App\Filament\PrintPartner\Resources\AssignedPrintOrderResource\Pages;

use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource;
use App\Filament\PrintPartner\Widgets\AssignedPrintQueueStatsWidget;
use Filament\Resources\Pages\ListRecords;

class ListAssignedPrintOrders extends ListRecords
{
    protected static string $resource = AssignedPrintOrderResource::class;

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            AssignedPrintQueueStatsWidget::class,
        ];
    }
}
