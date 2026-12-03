<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Services\AdminOperationsService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->record) ?? false)
                ->after(function (): void {
                    app()[PermissionRegistrar::class]->forgetCachedPermissions();
                    app(AdminOperationsService::class)->recordAudit(
                        action: 'role.deleted',
                        subject: $this->record,
                        actor: auth()->user(),
                        before: ['name' => $this->record->name],
                        after: ['deleted' => true],
                        ip: request()->ip(),
                        userAgent: request()->userAgent(),
                    );
                }),
        ];
    }

    protected function afterSave(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
