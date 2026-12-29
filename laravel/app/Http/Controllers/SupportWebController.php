<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Services\SupportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Reader-facing Support Tickets (READER-003) wired directly into Filament SupportTicketResource.
 */
class SupportWebController extends Controller
{
    public function __construct(
        private readonly SupportService $support,
    ) {}

    public function index(Request $request): View
    {
        $tickets = SupportTicket::query()
            ->where('user_id', $request->user()->id)
            ->with(['messages' => fn ($q) => $q->where('is_internal', false)->orderBy('id')])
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

        $ticket = $this->support->createTicket(
            $request->user(),
            (string) $validated['subject'],
            (string) $validated['message'],
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()
            ->route('support.index')
            ->with('status', __('support.tickets.created_flash', ['ticket' => $ticket->ticket_number]));
    }

    public function storeApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket = $this->support->createTicket(
            $request->user(),
            (string) $validated['subject'],
            (string) $validated['message'],
            $request->ip(),
            $request->userAgent(),
        );

        return response()->json([
            'data' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
            ],
        ], 201);
    }

    public function listApi(Request $request): JsonResponse
    {
        $tickets = $this->support->listForUser($request->user());

        return response()->json([
            'data' => $tickets->map(fn (SupportTicket $ticket): array => $this->serializeTicket($ticket))->values(),
        ]);
    }

    public function showApi(Request $request, SupportTicket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        $ticket = $this->support->thread($ticket);

        return response()->json([
            'data' => array_merge($this->serializeTicket($ticket), [
                'messages' => $ticket->messages->map(fn ($message): array => [
                    'id' => $message->id,
                    'sender_role' => $message->sender_role,
                    'body' => $message->body,
                    'sender' => $message->sender ? [
                        'id' => $message->sender->id,
                        'name' => $message->sender->name,
                    ] : null,
                    'created_at' => $message->created_at?->toIso8601String(),
                ])->values(),
            ]),
        ]);
    }

    public function replyApi(Request $request, SupportTicket $ticket): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $message = $this->support->addReaderReply(
            $ticket,
            $request->user(),
            (string) $validated['body'],
        );

        return response()->json([
            'data' => [
                'id' => $message->id,
                'support_ticket_id' => $message->support_ticket_id,
                'sender_role' => $message->sender_role,
                'body' => $message->body,
                'created_at' => $message->created_at?->toIso8601String(),
                'ticket_status' => 'open',
            ],
        ], 201);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $this->support->addReaderReply($ticket, $request->user(), (string) $validated['body']);

        return redirect()
            ->route('support.index')
            ->with('status', __('support.tickets.reply_added_flash', ['ticket' => $ticket->ticket_number]));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTicket(SupportTicket $ticket): array
    {
        $latestMessage = $ticket->relationLoaded('latestPublicMessage')
            ? $ticket->latestPublicMessage
            : ($ticket->relationLoaded('latestMessage') && ! $ticket->latestMessage?->is_internal ? $ticket->latestMessage : null);

        return [
            'id' => $ticket->id,
            'ticket_number' => $ticket->ticket_number,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'last_replied_at' => $ticket->last_replied_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
            'updated_at' => $ticket->updated_at?->toIso8601String(),
            'last_message' => $latestMessage ? [
                'id' => $latestMessage->id,
                'sender_role' => $latestMessage->sender_role,
                'body' => $latestMessage->body,
                'created_at' => $latestMessage->created_at?->toIso8601String(),
            ] : null,
            'last_message_preview' => $latestMessage ? Str::limit($latestMessage->body, 140) : null,
        ];
    }
}
