<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupportService
{
    public function createTicket(User $user, string $subject, string $message, ?string $ip = null, ?string $userAgent = null): SupportTicket
    {
        $cleanSubject = trim($subject);
        $cleanMessage = trim($message);

        if ($cleanSubject === '' || $cleanMessage === '') {
            throw ValidationException::withMessages([
                'message' => 'Subject and message are required.',
            ]);
        }

        return DB::transaction(function () use ($user, $cleanSubject, $cleanMessage, $ip, $userAgent): SupportTicket {
            $ticket = SupportTicket::query()->create([
                'user_id' => $user->id,
                'requester_name' => $user->name,
                'requester_email' => $user->email ?: ($user->phone ?: 'reader@learnvow.com'),
                'subject' => $cleanSubject,
                'status' => 'open',
                'last_replied_by' => $user->id,
                'last_replied_at' => now(),
            ]);

            SupportMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'sender_id' => $user->id,
                'sender_role' => 'reader',
                'body' => $cleanMessage,
            ]);

            AuditLog::query()->create([
                'actor_id' => $user->id,
                'action' => 'support_ticket.created',
                'subject_type' => SupportTicket::class,
                'subject_id' => $ticket->id,
                'after' => ['ticket_number' => $ticket->ticket_number, 'subject' => $ticket->subject],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            return $ticket;
        });
    }

    /**
     * @return Collection<int, SupportTicket>
     */
    public function listForUser(User $user, int $limit = 50): Collection
    {
        return SupportTicket::query()
            ->where('user_id', $user->id)
            ->with('latestPublicMessage')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function thread(SupportTicket $ticket): SupportTicket
    {
        return $ticket->load([
            'messages' => fn ($query) => $query->where('is_internal', false)->orderBy('id'),
            'messages.sender:id,name',
            'latestPublicMessage',
        ]);
    }

    public function addReaderReply(SupportTicket $ticket, User $user, string $body): SupportMessage
    {
        if ($ticket->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this support ticket.');
        }

        $cleanBody = trim($body);
        if ($cleanBody === '') {
            throw ValidationException::withMessages([
                'body' => __('support.tickets.empty_reply'),
            ]);
        }

        return DB::transaction(function () use ($ticket, $user, $cleanBody): SupportMessage {
            $locked = SupportTicket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'closed') {
                throw ValidationException::withMessages([
                    'body' => __('support.tickets.closed_cannot_reply'),
                ]);
            }

            $message = SupportMessage::query()->create([
                'support_ticket_id' => $locked->id,
                'sender_id' => $user->id,
                'sender_role' => 'reader',
                'body' => $cleanBody,
                'is_internal' => false,
            ]);

            $locked->forceFill([
                'status' => 'open',
                'last_replied_by' => $user->id,
                'last_replied_at' => now(),
            ])->save();

            return $message;
        });
    }
}
