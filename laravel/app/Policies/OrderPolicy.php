<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'super-admin']) || $order->user_id === $user->id;
    }

    public function downloadInvoice(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    public function refund(User $user, Order $order): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']);
    }
}
