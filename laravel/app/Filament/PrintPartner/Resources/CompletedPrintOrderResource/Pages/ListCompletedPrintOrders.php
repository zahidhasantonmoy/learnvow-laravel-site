<?php

namespace App\Filament\PrintPartner\Resources\CompletedPrintOrderResource\Pages;

use App\Filament\PrintPartner\Resources\CompletedPrintOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListCompletedPrintOrders extends ListRecords
{
    protected static string $resource = CompletedPrintOrderResource::class;
}
