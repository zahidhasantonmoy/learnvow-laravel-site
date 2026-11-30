<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Services\RoleManagementService;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        $roleNames = $this->data['role_names'] ?? ['reader'];

        app(RoleManagementService::class)->syncUserRoles(
            target: $this->record,
            roleNames: is_array($roleNames) && $roleNames !== [] ? $roleNames : ['reader'],
            actor: auth()->user(),
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );
    }
}
