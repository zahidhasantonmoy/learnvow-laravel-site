<?php

namespace App\Filament\Resources\BannerResource\Pages;

use App\Filament\Resources\BannerResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\EditRecord;

class EditBanner extends EditRecord
{
    protected static string $resource = BannerResource::class;

    protected function afterSave(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'banner.updated',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['title' => $this->record->title, 'is_active' => $this->record->is_active],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
