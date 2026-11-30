<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public function view(User $user, User $target): bool
    {
        return $this->viewAny($user) || $user->id === $target->id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public function manageRoles(User $user): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public function suspendOrBan(User $user, User $target): bool
    {
        if (! $user->isSuperAdmin() || $user->isBlocked()) {
            return false;
        }

        // Sole Super Admin account can never be suspended or banned.
        return ! $target->isSuperAdmin();
    }

    public function delete(User $user, User $target): bool
    {
        if (! $user->isSuperAdmin() || $user->isBlocked()) {
            return false;
        }

        // Sole Super Admin account can never be deleted.
        return ! $target->isSuperAdmin();
    }
}
