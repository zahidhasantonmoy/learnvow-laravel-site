<?php

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Resources\CategoryResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function afterCreate(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'category.created',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['slug' => $this->record->slug, 'name' => $this->record->name],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
