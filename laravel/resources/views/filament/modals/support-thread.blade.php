<div class="lv-page" style="gap:0.875rem;font-size:0.875rem;">
    <div class="lv-card lv-card--compact" style="background:var(--lv-canvas);">
        <div class="lv-h3">{{ $ticket->subject }}</div>
        <div class="lv-xs" style="margin-top:0.35rem;">
            {{ __('support.thread.ticket_label') }}: <span class="lv-mono">{{ $ticket->ticket_number }}</span>
            · {{ __('support.thread.requester_label') }}: {{ $ticket->user?->name ?? $ticket->requester_name ?? 'Guest' }}
            · {{ __('support.thread.status_label') }}: <span class="lv-pill lv-pill--teal">{{ __('support.tickets.statuses.'.$ticket->status) }}</span>
        </div>
    </div>

    <div class="lv-page" style="gap:0.625rem;">
        @forelse($messages as $message)
            @php
                $isStaff = in_array($message->sender_role, ['support', 'admin', 'super-admin'], true);
            @endphp
            <div class="lv-card lv-card--compact {{ $isStaff ? 'lv-card--primary-soft' : '' }}">
                <div class="lv-row-between" style="font-size:0.75rem;">
                    <span style="font-weight:600;">
                        {{ $message->sender?->name ?? ($isStaff ? __('support.thread.staff_badge') : __('support.thread.reader_badge')) }}
                    </span>
                    <span class="lv-mono" style="opacity:0.8;">{{ $message->created_at?->format('d M Y, H:i') }}</span>
                </div>
                <p style="margin:0.5rem 0 0;white-space:pre-line;line-height:1.55;">{{ $message->body }}</p>
            </div>
        @empty
            <p class="lv-empty" style="margin-top:0;">{{ __('support.thread.empty') }}</p>
        @endforelse
    </div>
</div>
