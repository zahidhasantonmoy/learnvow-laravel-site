<?php

namespace App\Policies;

use App\Models\PrintOrder;
use App\Models\User;

class PrintOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'print-partner']);
    }

    public function view(User $user, PrintOrder $printOrder): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        if ($user->hasRole('print-partner') && $printOrder->assigned_partner_id === $user->id) {
            return true;
        }

        return $printOrder->user_id === $user->id;
    }

    public function updateStatus(User $user, PrintOrder $printOrder): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super-admin'])) {
            return true;
        }

        return $user->hasRole('print-partner') && $printOrder->assigned_partner_id === $user->id;
    }

    public function assignPartner(User $user, PrintOrder $printOrder): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }
}
