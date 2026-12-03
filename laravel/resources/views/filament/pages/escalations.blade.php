<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Escalated Support Tickets</h2>
                    <p class="mt-1 text-sm text-gray-500">Tickets escalated by Support to Admin/Super Admin for payment, refund, or policy resolution.</p>
                </div>
                <a href="{{ url('/admin/support-tickets?tableFilters[status][value]=escalated') }}" class="inline-flex items-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800">
                    Open in Support Inbox →
                </a>
            </div>

            @if ($tickets->isEmpty())
                <p class="mt-4 text-sm text-gray-500">No escalated tickets right now.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                            <tr>
                                <th class="py-2 pr-4">Ticket #</th>
                                <th class="py-2 pr-4">Subject</th>
                                <th class="py-2 pr-4">Requester</th>
                                <th class="py-2 pr-4">Assigned Admin</th>
                                <th class="py-2 pr-4">Messages</th>
                                <th class="py-2">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($tickets as $ticket)
                                <tr>
                                    <td class="py-2 pr-4 font-mono text-xs font-semibold">{{ $ticket->ticket_number }}</td>
                                    <td class="py-2 pr-4 font-medium">{{ $ticket->subject }}</td>
                                    <td class="py-2 pr-4">{{ $ticket->user?->name ?? $ticket->requester_name }}</td>
                                    <td class="py-2 pr-4">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                                    <td class="py-2 pr-4">{{ $ticket->messages_count }}</td>
                                    <td class="py-2">
                                        <a href="{{ url('/admin/support-tickets/'.$ticket->id) }}" class="text-emerald-700 hover:underline font-medium">Inspect →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
