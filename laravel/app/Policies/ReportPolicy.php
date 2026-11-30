<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'support']);
    }

    public function view(User $user, Report $report): bool
    {
        return $this->viewAny($user);
    }

    public function review(User $user, Report $report): bool
    {
        return $this->viewAny($user);
    }
}
