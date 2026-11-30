<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function afterSave(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'page.updated',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['slug' => $this->record->slug, 'is_published' => $this->record->is_published],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
