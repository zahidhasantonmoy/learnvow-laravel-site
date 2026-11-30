<div class="space-y-3 text-sm">
    <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <div class="font-semibold">{{ $ticket->subject }}</div>
        <div class="mt-1 text-xs text-gray-500">
            Ticket: <span class="font-mono">{{ $ticket->ticket_number }}</span>
            · Requester: {{ $ticket->user?->name ?? $ticket->requester_name ?? 'Unknown' }}
            · Status: <span class="uppercase">{{ $ticket->status }}</span>
        </div>
    </div>

    <div class="space-y-2">
        @forelse($messages as $message)
            @php($isStaff = in_array($message->sender_role, ['support', 'admin', 'super-admin'], true))
            <div class="rounded-lg border p-3 {{ $isStaff ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-800 dark:bg-emerald-950/30' : 'border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800/50' }}">
                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span class="font-medium">{{ $message->sender?->name ?? ($isStaff ? 'Staff' : 'User') }}</span>
                    <span>{{ $message->created_at?->format('d M Y, H:i') }}</span>
                </div>
                <p class="mt-1.5 whitespace-pre-line text-gray-800 dark:text-gray-200">{{ $message->body }}</p>
            </div>
        @empty
            <p class="text-xs text-gray-500">No messages recorded yet.</p>
        @endforelse
    </div>
</div>
