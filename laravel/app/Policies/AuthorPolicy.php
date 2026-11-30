<?php

namespace App\Policies;

use App\Models\Author;
use App\Models\User;

class AuthorPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public function view(User $user, Author $author): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'super-admin']) || $author->user_id === $user->id;
    }

    public function approve(User $user, Author $author): bool
    {
        if ($user->isBlocked() || ! $user->hasAnyRole(['admin', 'super-admin'])) {
            return false;
        }

        return $author->user_id !== $user->id || $user->isSuperAdmin();
    }

    public function viewEarnings(User $user, Author $author): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isApprovedAuthor() && $author->user_id === $user->id;
    }

    public function updateRevenueShare(User $user, Author $author): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }
}
