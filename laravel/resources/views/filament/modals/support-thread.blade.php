@php
    use App\Support\BnNumeral;

    $monthsBn = [
        1 => 'জানু', 2 => 'ফেব্রু', 3 => 'মার্চ', 4 => 'এপ্রিল',
        5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
        9 => 'সেপ্টে', 10 => 'অক্টো', 11 => 'নভে', 12 => 'ডিসে',
    ];
@endphp
<div class="lv-page" style="gap:0.875rem;font-size:0.875rem;">
    <div class="lv-card lv-card--compact" style="background:var(--lv-canvas);">
        <div class="lv-h3">{{ $ticket->subject }}</div>
        <div class="lv-xs" style="margin-top:0.35rem;">
            {{ __('support.thread.ticket_label') }}: <span class="lv-mono">{{ $ticket->ticket_number }}</span>
            · {{ __('support.thread.requester_label') }}: {{ $ticket->user?->name ?? $ticket->requester_name ?? __('support.tickets.guest') }}
            · {{ __('support.thread.status_label') }}: <span class="lv-pill lv-pill--teal">{{ __('support.tickets.statuses.'.$ticket->status) }}</span>
        </div>
    </div>

    <div class="lv-page" style="gap:0.625rem;">
        @forelse($messages as $message)
            @php
                $isStaff = in_array($message->sender_role, ['support', 'admin', 'super-admin'], true);
                $timeText = '';
                if ($message->created_at) {
                    if (app()->getLocale() === 'bn') {
                        $timeText = BnNumeral::convert($message->created_at->format('d')).' '.$monthsBn[(int) $message->created_at->format('n')].' '.BnNumeral::convert($message->created_at->format('Y, H:i'));
                    } else {
                        $timeText = $message->created_at->format('d M Y, H:i');
                    }
                }
            @endphp
            <div class="lv-card lv-card--compact {{ $isStaff ? 'lv-card--primary-soft' : '' }}">
                <div class="lv-row-between" style="font-size:0.75rem;">
                    <span style="font-weight:600;display:inline-flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                        {{ $message->sender?->name ?? ($isStaff ? __('support.thread.staff_badge') : __('support.thread.reader_badge')) }}
                        @if ($message->is_internal)
                            <span class="lv-pill lv-pill--amber" style="font-size:0.6875rem;">{{ __('support.thread.internal_badge') }}</span>
                        @endif
                    </span>
                    <span class="lv-mono" style="opacity:0.8;">{{ $timeText }}</span>
                </div>
                <p style="margin:0.5rem 0 0;white-space:pre-line;line-height:1.55;">{{ $message->body }}</p>
            </div>
        @empty
            <p class="lv-empty" style="margin-top:0;">{{ __('support.thread.empty') }}</p>
        @endforelse
    </div>
</div>
