<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function moderate(User $user, Review $review): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'support']);
    }

    public function reply(User $user, Review $review): bool
    {
        return $user->isApprovedAuthor() && $review->book?->author?->user_id === $user->id;
    }
}
