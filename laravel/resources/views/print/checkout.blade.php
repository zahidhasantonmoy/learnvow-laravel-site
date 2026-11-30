@extends('layouts.app', [
    'title' => __('launch.print.title').' — '.$book->title.' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="space-y-1">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('launch.print.title') }}</h1>
            <p class="text-sm text-navy/80">{{ $book->title }} — {{ $book->author?->pen_name }}</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- (a) Bangladesh Local Print-on-Demand (bd_pod) — intl_pod intentionally hidden until international launch --}}
        @if ($bdPod !== null)
            <section class="rounded-3xl bg-surface border border-border-warm p-6 sm:p-8 space-y-6">
                <div>
                    <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('launch.print.bd_pod_title') }}</h2>
                    <p class="text-sm text-navy/75 mt-1">{{ __('launch.print.bd_pod_sub') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="rounded-2xl bg-paper-alt border border-border-warm p-4 space-y-1.5">
                        <p class="text-xs font-bold uppercase text-brand">Edition Specs</p>
                        <p><strong>Trim Size:</strong> {{ $bdPod['specs']['trim_size'] }}</p>
                        <p><strong>Paper:</strong> {{ $bdPod['specs']['paper_type'] }}</p>
                        <p><strong>Binding:</strong> {{ $bdPod['specs']['binding'] }}</p>
                        <p><strong>Pages:</strong> {{ \App\Support\BnNumeral::convert($bdPod['specs']['page_count']) }}</p>
                    </div>

                    <div class="rounded-2xl bg-paper-alt border border-border-warm p-4 space-y-1.5">
                        <p class="text-xs font-bold uppercase text-brand">{{ __('launch.print.breakdown_heading') }}</p>
                        <div class="flex justify-between"><span>{{ __('launch.print.print_cost') }}</span><span>{{ \App\Support\BnNumeral::formatPrice($bdPod['print_cost_poisha']) }}</span></div>
                        <div class="flex justify-between"><span>{{ __('launch.print.delivery_fee') }}</span><span>{{ \App\Support\BnNumeral::formatPrice($bdPod['shipping_poisha']) }}</span></div>
                        <div class="flex justify-between"><span>{{ __('launch.print.author_share') }} ({{ $bdPod['author_share_pct'] }}%)</span><span>{{ \App\Support\BnNumeral::formatPrice($bdPod['author_share_poisha']) }}</span></div>
                        <div class="flex justify-between"><span>{{ __('launch.print.platform_share') }}</span><span>{{ \App\Support\BnNumeral::formatPrice($bdPod['platform_share_poisha']) }}</span></div>
                        <div class="flex justify-between font-bold text-brand-deep border-t border-border-warm pt-2">
                            <span>{{ __('launch.print.total_price') }}</span>
                            <span>{{ \App\Support\BnNumeral::formatPrice($bdPod['total_poisha']) }}</span>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('print.order.store', ['slug' => $book->slug]) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="pod-qty" class="block text-xs font-bold text-navy mb-1">Quantity</label>
                            <input id="pod-qty" type="number" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        </div>
                        <div>
                            <label for="pod-name" class="block text-xs font-bold text-navy mb-1">Recipient Name</label>
                            <input id="pod-name" type="text" name="shipping_name" value="{{ old('shipping_name', auth()->user()->name) }}" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        </div>
                        <div>
                            <label for="pod-phone" class="block text-xs font-bold text-navy mb-1">Recipient Phone</label>
                            <input id="pod-phone" type="tel" name="shipping_phone" value="{{ old('shipping_phone', auth()->user()->phone) }}" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="pod-city" class="block text-xs font-bold text-navy mb-1">City / District (Dhaka ৳60 · Outside ৳110)</label>
                            <input id="pod-city" type="text" name="shipping_city" value="{{ old('shipping_city', 'Dhaka') }}" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        </div>
                        <div>
                            <label for="pod-method" class="block text-xs font-bold text-navy mb-1">Payment Option</label>
                            <select id="pod-method" name="payment_method" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                                <option value="cod" @selected(old('payment_method', 'cod') === 'cod')>{{ __('launch.print.payment_cod') }}</option>
                                <option value="manual" @selected(old('payment_method') === 'manual')>{{ __('launch.print.payment_manual') }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="pod-address" class="block text-xs font-bold text-navy mb-1">Full Delivery Address</label>
                        <textarea id="pod-address" name="shipping_address" rows="2" required class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm">{{ old('shipping_address') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-paper-alt border border-border-warm p-4">
                        <div>
                            <label for="pod-provider" class="block text-xs font-bold text-navy mb-1">If Manual Transfer: Provider</label>
                            <select id="pod-provider" name="provider" class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-surface text-sm">
                                <option value="bkash">bKash ({{ $manualAccounts['bkash']['number'] ?? '' }})</option>
                                <option value="nagad">Nagad ({{ $manualAccounts['nagad']['number'] ?? '' }})</option>
                            </select>
                        </div>
                        <div>
                            <label for="pod-trx" class="block text-xs font-bold text-navy mb-1">If Manual Transfer: TrxID</label>
                            <input id="pod-trx" type="text" name="trx_id" value="{{ old('trx_id') }}" placeholder="e.g. BK9X72LM41" class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-surface font-mono uppercase text-sm">
                        </div>
                    </div>

                    <button type="submit" class="w-full min-h-12 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold text-sm cursor-pointer">
                        {{ __('launch.print.place_pod_btn') }}
                    </button>
                </form>
            </section>
        @endif

        {{-- (b) Licensed Watermarked Print-Ready PDF (print_pdf) --}}
        @if ($printPdf !== null)
            <section class="rounded-3xl bg-surface border border-border-warm p-6 sm:p-8 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('launch.print.print_pdf_title') }}</h2>
                        <p class="text-sm text-navy/75 mt-1">{{ __('launch.print.print_pdf_sub') }}</p>
                    </div>
                    <p class="text-2xl font-bold text-brand-deep">{{ \App\Support\BnNumeral::formatPrice($printPdf['price_poisha']) }}</p>
                </div>

                <p class="text-xs text-navy/80 rounded-xl bg-amber-50 border border-amber-200 p-3">
                    Personal use only: every page is stamped with your name, order number, and page number. Maximum {{ $printPdf['max_downloads'] }} downloads tracked in your account.
                </p>

                <form method="POST" action="{{ route('print.pdf.store', ['slug' => $book->slug]) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="pdf-method" class="block text-xs font-bold text-navy mb-1">Payment Option</label>
                            <select id="pdf-method" name="payment_method" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                                <option value="manual">{{ __('launch.print.payment_manual') }}</option>
                                @if ($balancePoisha >= $printPdf['price_poisha'])
                                    <option value="wallet">{{ __('launch.print.payment_wallet') }}</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label for="pdf-provider" class="block text-xs font-bold text-navy mb-1">Provider (Manual)</label>
                            <select id="pdf-provider" name="provider" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                            </select>
                        </div>
                        <div>
                            <label for="pdf-trx" class="block text-xs font-bold text-navy mb-1">TrxID (Manual)</label>
                            <input id="pdf-trx" type="text" name="trx_id" placeholder="e.g. NG8K11PP90" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper font-mono uppercase text-sm">
                        </div>
                    </div>
                    <button type="submit" class="w-full min-h-12 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold text-sm cursor-pointer">
                        {{ __('launch.print.buy_pdf_btn') }} ({{ \App\Support\BnNumeral::formatPrice($printPdf['price_poisha']) }})
                    </button>
                </form>
            </section>
        @endif
    </div>
@endsection
