@php
    $totalLabel = \App\Support\BnNumeral::formatMoney((int) $order->total_poisha);
    $firstBook = $order->items->first()?->book;
@endphp

@extends('layouts.app', ['title' => __('billing.order.title').' #'.$order->order_number.' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-brand-deep">{{ __('billing.order.title') }}</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('orders.index') }}" class="min-h-12 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy">
                    ← All Orders
                </a>
                <a href="{{ route('orders.invoice', $order) }}" class="min-h-12 px-4 inline-flex items-center rounded-xl border border-brand text-brand-deep bg-surface hover:bg-brand-soft text-sm font-semibold">
                    {{ __('billing.order.download_invoice') }}
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-5">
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

            {{-- Order Line Items (GP-001) --}}
            @if ($order->items->isNotEmpty())
                <div class="border-t border-border-warm pt-4 space-y-2">
                    <h2 class="text-xs font-bold uppercase text-navy/60">Items Purchased</h2>
                    <ul class="divide-y divide-border-warm rounded-xl border border-border-warm bg-paper">
                        @foreach ($order->items as $item)
                            <li class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                                <div>
                                    <p class="font-serif font-bold text-navy">{{ $item->book?->title ?? 'Item #'.$item->id }}</p>
                                    @if ($item->book?->author)
                                        <p class="text-xs text-navy/70">{{ $item->book->author->pen_name }}</p>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-brand-deep">{{ \App\Support\BnNumeral::formatMoney((int) $item->gross_poisha) }}</p>
                                    <p class="text-xs text-navy/60">Qty: 1</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($order->status === 'payment_submitted' || $order->status === 'pending')
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900 space-y-1">
                    <p>{{ __('billing.order.pending_notice') }}</p>
                    @if ($payment?->amount_mismatch)
                        <p class="font-semibold text-red-800">Amount mismatch detected on your submitted payment. Please submit the corrected TrxID below.</p>
                    @endif
                </div>

                {{-- Fix TrxID / Resubmit Manual Payment (READER-006 / X76) --}}
                <form method="POST" action="{{ route('orders.fix_trx', $order) }}" class="rounded-xl bg-paper-alt border border-border-warm p-5 space-y-4">
                    @csrf
                    <div>
                        <h2 class="font-serif text-lg font-bold text-brand-deep">Fix TrxID / Resubmit Payment</h2>
                        <p class="text-xs text-navy/75 mt-0.5">Entered the wrong TrxID or amount? Submitting here voids the previous unverified submission and replaces it.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="fix_provider" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.provider_label') }}</label>
                            <select id="fix_provider" name="provider" required class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                            </select>
                        </div>
                        <div>
                            <label for="fix_amount" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.amount_label') }}</label>
                            <input id="fix_amount" type="number" step="0.01" min="1" name="amount_bdt" value="{{ number_format($order->total_poisha / 100, 2, '.', '') }}" required class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        </div>
                        <div>
                            <label for="fix_trx_id" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.trx_id_label') }}</label>
                            <input id="fix_trx_id" type="text" name="trx_id" required placeholder="Corrected TrxID" class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-sm font-mono uppercase">
                        </div>
                        <div>
                            <label for="fix_sender" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.sender_label') }}</label>
                            <input id="fix_sender" type="text" name="sender_number" value="{{ auth()->user()?->phone }}" class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        </div>
                    </div>
                    <button type="submit" class="min-h-11 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white text-xs font-semibold cursor-pointer">
                        Replace &amp; Submit Corrected TrxID
                    </button>
                </form>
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

            <div class="pt-3 border-t border-border-warm flex flex-wrap items-center justify-between gap-2 text-xs text-navy/75">
                <span>Need help with this order or TrxID verification?</span>
                <a href="{{ route('support.index') }}" class="font-semibold text-brand-deep hover:underline">Open Support Chat / Ticket →</a>
            </div>
        </section>
    </div>
@endsection
