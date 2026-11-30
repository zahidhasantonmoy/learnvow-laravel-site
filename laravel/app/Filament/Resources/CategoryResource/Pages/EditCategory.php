<?php

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Resources\CategoryResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function afterSave(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'category.updated',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['slug' => $this->record->slug, 'name' => $this->record->name, 'is_active' => $this->record->is_active],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
