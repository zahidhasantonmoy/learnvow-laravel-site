@extends('layouts.app', ['title' => __('billing.gift.redeem_title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <div class="space-y-1">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('billing.gift.redeem_title') }}</h1>
            <p class="text-sm text-navy/75">{{ __('engagement.gifts.history_title') }}</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('gifts.redeem.store') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            <div>
                <label for="gift_code" class="block text-xs font-bold text-navy mb-1">{{ __('billing.gift.code_label') }}</label>
                <input id="gift_code" type="text" name="code" value="{{ old('code') }}" required placeholder="{{ __('billing.gift.code_placeholder') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper font-mono uppercase text-base text-navy">
            </div>
            <button type="submit" class="w-full min-h-12 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                {{ __('billing.gift.redeem_btn') }}
            </button>
        </form>

        {{-- Redeemed Gifts History --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('engagement.gifts.received_heading') }}</h2>
            @if ($receivedGifts->isEmpty())
                <p class="text-sm text-navy/70">{{ __('engagement.gifts.empty_received') }}</p>
            @else
                <ul class="divide-y divide-border-warm">
                    @foreach ($receivedGifts as $gift)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-serif font-bold text-navy">{{ $gift->book?->title }}</p>
                                <p class="text-xs text-navy/70">
                                    <span class="font-mono">{{ $gift->code }}</span>
                                    @if ($gift->sender)
                                        · From {{ $gift->sender->name }}
                                    @endif
                                    · {{ $gift->redeemed_at?->format('d M Y') }}
                                </p>
                                @if ($gift->message)
                                    <p class="text-xs text-navy/80 italic mt-1">“{{ $gift->message }}”</p>
                                @endif
                            </div>
                            @if ($gift->book)
                                <a href="{{ route('reader.show', ['slug' => $gift->book->slug]) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-brand text-white text-xs font-semibold">
                                    Read
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Sent Gifts History --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('engagement.gifts.sent_heading') }}</h2>
            @if ($sentGifts->isEmpty())
                <p class="text-sm text-navy/70">{{ __('engagement.gifts.empty_sent') }}</p>
            @else
                <ul class="divide-y divide-border-warm">
                    @foreach ($sentGifts as $gift)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-serif font-bold text-navy">{{ $gift->book?->title }}</p>
                                <p class="text-xs text-navy/70">
                                    <span class="font-mono font-semibold">{{ $gift->code }}</span>
                                    · To: {{ $gift->recipient_contact }}
                                    @if ($gift->redeemedBy)
                                        · Redeemed by {{ $gift->redeemedBy->name }}
                                    @endif
                                </p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $gift->status === 'redeemed' ? 'bg-brand-soft text-brand-deep' : ($gift->status === 'active' ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-900') }}">
                                {{ ucfirst($gift->status) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
