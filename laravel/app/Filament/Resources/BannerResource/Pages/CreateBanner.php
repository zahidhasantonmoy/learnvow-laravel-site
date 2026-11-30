<?php

namespace App\Filament\Resources\BannerResource\Pages;

use App\Filament\Resources\BannerResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\CreateRecord;

class CreateBanner extends CreateRecord
{
    protected static string $resource = BannerResource::class;

    protected function afterCreate(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'banner.created',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['title' => $this->record->title, 'placement' => $this->record->placement],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
