@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="lv-page">
        <div class="lv-grid-2">
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('support.escalations.active_count') }}</p>
                <p class="lv-kpi-val lv-kpi-val--danger">{{ BnNumeral::convert($tickets->count()) }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('support.escalations.resolved_count') }}</p>
                <p class="lv-kpi-val lv-kpi-val--primary">{{ BnNumeral::convert($resolvedCount ?? 0) }}</p>
            </div>
        </div>

        <section class="lv-card">
            <div class="lv-row-between">
                <div>
                    <h2 class="lv-h2">{{ __('support.escalations.title') }}</h2>
                    <p class="lv-muted">{{ __('support.escalations.subtitle') }}</p>
                </div>
                <a href="{{ url('/admin/support-tickets?tableFilters[status][value]=escalated') }}" class="lv-btn-pill lv-btn-pill--primary">
                    {{ __('support.escalations.open_inbox') }}
                </a>
            </div>

            @if ($tickets->isEmpty())
                <p class="lv-empty">{{ __('support.escalations.empty') }}</p>
            @else
                <div class="lv-table-wrap">
                    <table class="lv-table">
                        <thead>
                            <tr>
                                <th>{{ __('support.tickets.ticket_number') }}</th>
                                <th>{{ __('support.tickets.subject') }}</th>
                                <th>{{ __('support.tickets.requester') }}</th>
                                <th>{{ __('support.tickets.assigned_to') }}</th>
                                <th>{{ __('support.tickets.messages') }}</th>
                                <th>{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tickets as $ticket)
                                <tr>
                                    <td class="lv-mono" style="font-size:0.75rem;font-weight:700;">{{ $ticket->ticket_number }}</td>
                                    <td style="font-weight:600;">{{ $ticket->subject }}</td>
                                    <td>{{ $ticket->user?->name ?? $ticket->requester_name }}</td>
                                    <td>{{ $ticket->assignee?->name ?? __('support.escalations.unassigned') }}</td>
                                    <td>{{ BnNumeral::convert((int) $ticket->messages_count) }}</td>
                                    <td>
                                        <a href="{{ url('/admin/support-tickets/'.$ticket->id) }}" class="lv-accent" style="text-decoration:none;">
                                            {{ __('support.escalations.inspect') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
