<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public function view(User $user, Device $device): bool
    {
        return ! $user->isBlocked() && ($user->isSuperAdmin() || $device->user_id === $user->id);
    }

    public function revoke(User $user, Device $device): bool
    {
        return ! $user->isBlocked() && ($user->isSuperAdmin() || $device->user_id === $user->id);
    }
}
