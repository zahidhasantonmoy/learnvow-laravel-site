<?php

namespace App\Filament\PrintPartner\Resources\AssignedPrintOrderResource\Pages;

use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListAssignedPrintOrders extends ListRecords
{
    protected static string $resource = AssignedPrintOrderResource::class;
}
