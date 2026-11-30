<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Services\RoleManagementService;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function afterSave(): void
    {
        $roleNames = $this->data['role_names'] ?? $this->record->getRoleNames()->values()->all();

        app(RoleManagementService::class)->syncUserRoles(
            target: $this->record,
            roleNames: is_array($roleNames) ? $roleNames : [],
            actor: auth()->user(),
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
