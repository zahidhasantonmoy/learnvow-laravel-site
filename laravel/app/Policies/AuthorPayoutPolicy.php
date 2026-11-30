<?php

namespace App\Policies;

use App\Models\Author;
use App\Models\AuthorPayout;
use App\Models\User;

class AuthorPayoutPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked()
            && ($user->isSuperAdmin() || $user->hasRole('admin') || $user->isApprovedAuthor());
    }

    public function view(User $user, AuthorPayout $payout): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->hasRole('admin')) {
            return true;
        }

        return $user->isApprovedAuthor() && $payout->author?->user_id === $user->id;
    }

    public function request(User $user, Author $author): bool
    {
        return $user->isApprovedAuthor() && $author->user_id === $user->id;
    }

    /**
     * Payout approval & marking paid is strictly Super Admin ONLY — Admin sees requests but cannot approve.
     */
    public function approve(User $user, AuthorPayout $payout): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public function markPaid(User $user, AuthorPayout $payout): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }
}
