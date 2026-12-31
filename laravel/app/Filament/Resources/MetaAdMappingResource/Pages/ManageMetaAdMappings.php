<?php

namespace App\Filament\Resources\MetaAdMappingResource\Pages;

use App\Filament\Resources\MetaAdMappingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMetaAdMappings extends ManageRecords
{
    protected static string $resource = MetaAdMappingResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
