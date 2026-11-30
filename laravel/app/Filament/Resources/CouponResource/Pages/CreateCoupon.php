<?php

namespace App\Filament\Resources\CouponResource\Pages;

use App\Filament\Resources\CouponResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\CreateRecord;

class CreateCoupon extends CreateRecord
{
    protected static string $resource = CouponResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'coupon.created',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: [
                'code' => $this->record->code,
                'type' => $this->record->type,
                'value' => $this->record->value,
                'book_id' => $this->record->book_id,
            ],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
