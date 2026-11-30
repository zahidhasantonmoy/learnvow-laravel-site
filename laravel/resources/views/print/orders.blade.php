@extends('layouts.app', [
    'title' => __('launch.print.my_orders_title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('launch.print.my_orders_title') }}</h1>

        {{-- Licensed Print-Ready PDFs --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('launch.print.print_pdf_title') }}</h2>
            @if ($pdfDownloads->isEmpty())
                <p class="text-sm text-navy/70">No licensed print-ready PDFs yet.</p>
            @else
                <ul class="divide-y divide-border-warm">
                    @foreach ($pdfDownloads as $dl)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-serif font-bold text-navy">{{ $dl->book?->title }}</p>
                                <p class="text-xs text-navy/70">
                                    Order {{ $dl->order?->order_number }} · Downloads: {{ $dl->download_count }} / {{ $dl->max_downloads }}
                                </p>
                            </div>
                            @if ($dl->revoked_at === null && $dl->download_count < $dl->max_downloads)
                                <a href="{{ route('print_pdfs.download', $dl) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-brand text-white text-xs font-semibold">
                                    {{ __('launch.print.download_pdf_btn') }}
                                </a>
                            @else
                                <span class="text-xs font-semibold text-red-700">{{ __('launch.print.download_limit_reached') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Physical Print Orders --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('launch.print.bd_pod_title') }}</h2>
            @if ($printOrders->isEmpty())
                <p class="text-sm text-navy/70">No print orders placed yet.</p>
            @else
                <ul class="divide-y divide-border-warm">
                    @foreach ($printOrders as $po)
                        <li class="py-4 space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-serif font-bold text-navy">{{ $po->book?->title }} (x{{ $po->quantity }})</p>
                                <span class="px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold uppercase">{{ $po->status }}</span>
                            </div>
                            <p class="text-xs text-navy/70">
                                Order {{ $po->order?->order_number }} · {{ strtoupper($po->payment_method) }} · Total {{ \App\Support\BnNumeral::formatPrice($po->total_poisha) }}
                            </p>
                            @if ($po->tracking_number)
                                <p class="text-xs font-semibold text-brand-deep">Tracking: {{ $po->courier }} — {{ $po->tracking_number }}</p>
                            @endif
                            @if ($po->tracking_notes)
                                <p class="text-xs text-navy/75">{{ $po->tracking_notes }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
