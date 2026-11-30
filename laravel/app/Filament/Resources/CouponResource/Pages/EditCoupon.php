<?php

namespace App\Filament\Resources\CouponResource\Pages;

use App\Filament\Resources\CouponResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\EditRecord;

class EditCoupon extends EditRecord
{
    protected static string $resource = CouponResource::class;

    protected function afterSave(): void
    {
        app(AdminOperationsService::class)->recordAudit(
            action: 'coupon.updated',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: [
                'code' => $this->record->code,
                'type' => $this->record->type,
                'value' => $this->record->value,
                'book_id' => $this->record->book_id,
                'is_active' => $this->record->is_active,
            ],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
