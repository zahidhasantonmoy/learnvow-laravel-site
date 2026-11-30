<?php

namespace App\Policies;

use App\Models\PlatformSetting;
use App\Models\User;

class PlatformSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public function view(User $user, PlatformSetting $setting): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ?PlatformSetting $setting = null): bool
    {
        return $this->viewAny($user);
    }
}
