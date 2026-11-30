@php
    $totalLabel = \App\Support\BnNumeral::formatPrice((int) $order->total_poisha);
    $firstBook = $order->items->first()?->book;
@endphp

@extends('layouts.app', ['title' => __('billing.order.title').' #'.$order->order_number.' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-brand-deep">{{ __('billing.order.title') }}</h1>
            <a href="{{ route('orders.invoice', $order) }}" class="min-h-12 px-4 inline-flex items-center rounded-xl border border-brand text-brand-deep bg-surface hover:bg-brand-soft text-sm font-semibold">
                {{ __('billing.order.download_invoice') }}
            </a>
        </div>

        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-bold uppercase text-navy/60">{{ __('billing.order.order_number') }}</dt>
                    <dd class="font-mono font-bold text-navy mt-0.5">{{ $order->order_number }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase text-navy/60">{{ __('billing.order.status') }}</dt>
                    <dd class="font-bold uppercase text-brand-deep mt-0.5">{{ $order->status }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase text-navy/60">{{ __('billing.order.total') }}</dt>
                    <dd class="font-bold text-navy mt-0.5">{{ $totalLabel }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase text-navy/60">{{ __('billing.order.trx_id') }}</dt>
                    <dd class="font-mono font-semibold text-navy mt-0.5">{{ $payment?->trx_id ?: strtoupper((string) $payment?->method) }}</dd>
                </div>
            </dl>

            @if ($order->status === 'payment_submitted' || $order->status === 'pending')
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900">
                    {{ __('billing.order.pending_notice') }}
                </div>
            @endif

            @if ($order->type === 'gift')
                @if ($order->giftCode)
                    <div class="rounded-xl bg-brand-soft border border-brand/30 p-5 space-y-2">
                        <p class="text-xs font-bold uppercase text-brand-deep">{{ __('billing.order.gift_code_heading') }}</p>
                        <p class="font-mono text-2xl font-bold text-navy tracking-wider">{{ $order->giftCode->code }}</p>
                        <p class="text-xs text-navy/80">Recipient: {{ $order->giftCode->recipient_contact }} · Status: {{ strtoupper($order->giftCode->status) }}</p>
                    </div>
                @else
                    <p class="text-sm text-navy/75">{{ __('billing.order.gift_code_pending') }}</p>
                @endif
            @endif

            @if ($order->status === 'paid' && $order->type === 'book' && $firstBook)
                <div class="pt-2">
                    <a href="{{ route('reader.show', ['slug' => $firstBook->slug]) }}" class="min-h-12 px-6 inline-flex items-center rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold text-sm">
                        {{ __('billing.order.read_now') }} →
                    </a>
                </div>
            @endif
        </section>
    </div>
@endsection
