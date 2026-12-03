<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Reader-facing Support Tickets (READER-003) wired directly into Filament SupportTicketResource.
 */
class SupportWebController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = SupportTicket::query()
            ->where('user_id', $request->user()->id)
            ->with('messages')
            ->latest('id')
            ->get();

        return view('support.index', [
            'tickets' => $tickets,
            'noIndex' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket = $this->createTicket($request->user(), $validated['subject'], $validated['message'], $request->ip(), $request->userAgent());

        return redirect()
            ->route('support.index')
            ->with('status', "Support ticket {$ticket->ticket_number} created. Our team will reply soon.");
    }

    public function storeApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket = $this->createTicket($request->user(), $validated['subject'], $validated['message'], $request->ip(), $request->userAgent());

        return response()->json([
            'data' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
            ],
        ], 201);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ]);

        SupportMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'sender_id' => $request->user()->id,
            'sender_role' => 'reader',
            'body' => trim((string) $validated['body']),
        ]);

        $ticket->forceFill([
            'status' => 'open',
            'last_replied_by' => $request->user()->id,
            'last_replied_at' => now(),
        ])->save();

        return redirect()->route('support.index')->with('status', 'Reply added to ticket '.$ticket->ticket_number.'.');
    }

    private function createTicket(User $user, string $subject, string $message, ?string $ip, ?string $userAgent): SupportTicket
    {
        return DB::transaction(function () use ($user, $subject, $message, $ip, $userAgent): SupportTicket {
            $ticket = SupportTicket::query()->create([
                'user_id' => $user->id,
                'requester_name' => $user->name,
                'requester_email' => $user->email ?: ($user->phone ?: 'reader@learnvow.com'),
                'subject' => trim($subject),
                'status' => 'open',
                'last_replied_by' => $user->id,
                'last_replied_at' => now(),
            ]);

            SupportMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'sender_id' => $user->id,
                'sender_role' => 'reader',
                'body' => trim($message),
            ]);

            AuditLog::query()->create([
                'actor_id' => $user->id,
                'action' => 'support_ticket.created',
                'subject_type' => SupportTicket::class,
                'subject_id' => $ticket->id,
                'after' => ['ticket_number' => $ticket->ticket_number, 'subject' => $ticket->subject],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            return $ticket;
        });
    }
}
