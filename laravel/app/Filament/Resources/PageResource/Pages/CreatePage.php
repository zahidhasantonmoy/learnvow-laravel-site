<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function afterCreate(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'page.created',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['slug' => $this->record->slug, 'page_type' => $this->record->page_type],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
