<?php

namespace App\Filament\Resources\FaqResource\Pages;

use App\Filament\Resources\FaqResource;
use App\Services\AdminOperationsService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFaq extends EditRecord
{
    protected static string $resource = FaqResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function afterSave(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'faq.updated',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: ['question_en' => $this->record->question_en, 'is_published' => $this->record->is_published],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
