@extends('layouts.app', [
    'title' => __('engagement.referrals.title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="space-y-2">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.referrals.title') }}</h1>
            <p class="text-sm text-navy/80">{{ __('engagement.referrals.subtitle', ['days' => $dashboard['reward_days']]) }}</p>
        </div>

        <section class="rounded-3xl bg-brand-deep text-paper p-6 sm:p-8 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-white/10 p-4">
                    <p class="text-xs uppercase tracking-wider opacity-80">{{ __('engagement.referrals.your_code') }}</p>
                    <p class="font-mono text-2xl font-bold mt-1">{{ $dashboard['referral_code'] }}</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-4">
                    <p class="text-xs uppercase tracking-wider opacity-80">{{ __('engagement.referrals.bonus_days_earned') }}</p>
                    <p class="text-2xl font-bold mt-1">{{ \App\Support\BnNumeral::convert($dashboard['total_bonus_days']) }} days</p>
                    <p class="text-xs opacity-80 mt-1">{{ __('engagement.referrals.monthly_usage', ['used' => $dashboard['monthly_used'], 'cap' => $dashboard['monthly_cap']]) }}</p>
                </div>
            </div>

            <div class="space-y-1">
                <label for="invite-link-field" class="block text-xs uppercase tracking-wider opacity-80">{{ __('engagement.referrals.invite_link') }}</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input id="invite-link-field" type="text" readonly value="{{ $dashboard['invite_url'] }}" class="flex-1 min-h-12 px-4 rounded-xl bg-paper text-navy font-mono text-sm">
                    <button
                        type="button"
                        id="copy-invite-btn"
                        data-copied-label="{{ __('engagement.referrals.copied') }}"
                        data-default-label="{{ __('engagement.referrals.copy_btn') }}"
                        class="min-h-12 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shrink-0 cursor-pointer transition"
                    >
                        {{ __('engagement.referrals.copy_btn') }}
                    </button>
                </div>
            </div>
        </section>

        <script>
            (function () {
                const btn = document.getElementById('copy-invite-btn');
                const field = document.getElementById('invite-link-field');
                if (!btn || !field) return;
                btn.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText(field.value);
                    } catch (_) {
                        field.select();
                        document.execCommand('copy');
                    }
                    const prev = btn.dataset.defaultLabel || btn.textContent;
                    btn.textContent = btn.dataset.copiedLabel || 'Copied!';
                    setTimeout(() => { btn.textContent = prev; }, 2000);
                });
            })();
        </script>

        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('engagement.referrals.history_heading') }}</h2>
            @if ($dashboard['referrals']->isEmpty())
                <p class="text-sm text-navy/75">{{ __('engagement.referrals.empty') }}</p>
            @else
                <ul class="divide-y divide-border-warm">
                    @foreach ($dashboard['referrals'] as $ref)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold text-sm text-navy">{{ $ref->referee?->name ?? 'Invited Reader' }}</p>
                                <p class="text-xs text-navy/65">{{ $ref->created_at?->format('d M Y') }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $ref->status === 'rewarded' ? 'bg-brand-soft text-brand-deep' : 'bg-red-100 text-red-900' }}">
                                {{ $ref->status === 'rewarded' ? "+{$ref->reward_days}d Premium" : 'Rejected ('.$ref->rejection_reason.')' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
