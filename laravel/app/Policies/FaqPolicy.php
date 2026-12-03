<?php

namespace App\Policies;

use App\Models\Faq;
use App\Models\User;

class FaqPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'support']);
    }

    public function view(User $user, Faq $faq): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Faq $faq): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Faq $faq): bool
    {
        return $this->viewAny($user);
    }
}
