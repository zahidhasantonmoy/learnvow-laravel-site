<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'super-admin']) || $payment->user_id === $user->id;
    }

    public function verify(User $user, Payment $payment): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }
}
