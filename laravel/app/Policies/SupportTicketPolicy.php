<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'support']);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super-admin', 'support'])) {
            return true;
        }

        return $ticket->user_id === $user->id;
    }

    public function reply(User $user, SupportTicket $ticket): bool
    {
        return ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'support']);
    }

    public function close(User $user, SupportTicket $ticket): bool
    {
        return $this->reply($user, $ticket);
    }
}
