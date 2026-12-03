<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Services\AdminOperationsService;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\PermissionRegistrar;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['guard_name'] = 'web';

        return $data;
    }

    protected function afterCreate(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        app(AdminOperationsService::class)->recordAudit(
            action: 'role.created',
            subject: $this->record,
            actor: auth()->user(),
            before: null,
            after: [
                'name' => $this->record->name,
                'guard_name' => $this->record->guard_name,
            ],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
