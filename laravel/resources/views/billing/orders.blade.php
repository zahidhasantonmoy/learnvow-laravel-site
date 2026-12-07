@php
    $isBn = app()->getLocale() === 'bn';
@endphp
@extends('layouts.app', ['title' => ($isBn ? 'আমার অর্ডারসমূহ' : 'My Orders').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ $isBn ? 'আমার অর্ডারসমূহ' : 'My Orders' }}</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('library.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">{{ $isBn ? 'আমার লাইব্রেরি' : 'My Library' }}</a>
                <a href="{{ route('wallet.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">{{ __('billing.account_balance_label') }}</a>
            </div>
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                {{ $isBn ? 'আপনি এখনো কোনো অর্ডার করেননি।' : 'You have not placed any orders yet.' }}
            </div>
        @else
            <div class="space-y-3">
                @foreach ($orders as $order)
                    @php
                        $latestPayment = $order->payments->sortByDesc('id')->first();
                    @endphp
                    <article class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-bold text-navy">{{ $order->order_number }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ match($order->status) { 'paid' => 'bg-brand-soft text-brand-deep', 'payment_submitted', 'pending' => 'bg-amber-100 text-amber-900', default => 'bg-red-100 text-red-800' } }}">
                                    {{ $order->status }}
                                </span>
                                <span class="text-xs uppercase text-navy/60">{{ $order->type }}</span>
                            </div>
                            <p class="text-sm font-semibold text-navy">
                                {{ \App\Support\BnNumeral::formatMoney((int) $order->total_poisha) }}
                                @if ($order->items->isNotEmpty())
                                    · {{ $order->items->pluck('book.title')->filter()->implode(', ') }}
                                @endif
                            </p>
                            <p class="text-xs text-navy/70">
                                {{ $order->created_at?->format('d M Y, H:i') }}
                                @if ($latestPayment?->trx_id)
                                    · TrxID: <span class="font-mono">{{ $latestPayment->trx_id }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('orders.show', $order) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-brand text-brand-deep bg-paper text-xs font-semibold">
                                View Order / Fix TrxID →
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
