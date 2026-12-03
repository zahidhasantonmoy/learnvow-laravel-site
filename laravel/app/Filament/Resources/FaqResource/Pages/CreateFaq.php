<?php

namespace App\Filament\Resources\FaqResource\Pages;

use App\Filament\Resources\FaqResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\CreateRecord;

class CreateFaq extends CreateRecord
{
    protected static string $resource = FaqResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'faq.created',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['question_en' => $this->record->question_en, 'is_published' => $this->record->is_published],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
