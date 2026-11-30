<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    public function viewAny(?User $user): bool
    {
        if ($user === null) {
            return true; // Guest
        }

        if ($user->isBlocked()) {
            return false;
        }

        // External Print Partner sees only assigned print orders unless they also hold a reader/staff role.
        return $user->hasAnyRole(['reader', 'author', 'admin', 'super-admin', 'support']);
    }

    public function view(?User $user, Book $book): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($book->status === 'published') {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'super-admin', 'support'])
            || ($user->isApprovedAuthor() && $book->author?->user_id === $user->id);
    }

    public function readFree(User $user, Book $book): bool
    {
        return ! $user->isBlocked()
            && $book->is_free
            && $user->hasAnyRole(['reader', 'author', 'admin', 'super-admin']);
    }

    public function buy(User $user, Book $book): bool
    {
        if ($user->isBlocked() || ! $user->hasAnyRole(['reader', 'author'])) {
            return false;
        }

        // Edge Case 4: An author cannot buy their own book.
        if ($book->author?->user_id === $user->id) {
            return false;
        }

        // Edge Case 6: Suspended author's books stop selling (existing buyers keep access).
        if ($book->isAuthorSuspended()) {
            return false;
        }

        return $book->status === 'published' && ! $book->is_free;
    }

    public function readPremium(User $user, Book $book): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['reader', 'author'])
            && $book->is_subscription_included
            && $user->canUsePremium();
    }

    public function create(User $user): bool
    {
        return $user->isApprovedAuthor() || ($user->isSuperAdmin() && ! $user->isBlocked());
    }

    public function publish(User $user): bool
    {
        return $this->create($user);
    }

    public function update(User $user, Book $book): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isApprovedAuthor() && $book->author?->user_id === $user->id;
    }

    public function delete(User $user, Book $book): bool
    {
        return $user->isSuperAdmin() && ! $user->isBlocked();
    }

    public function approve(User $user, Book $book): bool
    {
        if ($user->isBlocked() || ! $user->hasAnyRole(['admin', 'super-admin'])) {
            return false;
        }

        // Author cannot approve their own book.
        return $book->author?->user_id !== $user->id || $user->isSuperAdmin();
    }

    public function hideReported(User $user, Book $book): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'support']);
    }
}
