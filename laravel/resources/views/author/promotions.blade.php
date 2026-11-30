@extends('layouts.app', ['title' => __('author.promotions.title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div>
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.promotions.title') }}</h1>
            <p class="text-sm text-navy/80 mt-1">{{ __('author.promotions.subtitle') }}</p>
        </div>

        @include('author._nav')

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('author.promotions.store') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="book_id" class="block text-xs font-bold text-navy mb-1">{{ __('author.promotions.book_label') }}</label>
                    <select id="book_id" name="book_id" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        @foreach ($publishedBooks as $b)
                            <option value="{{ $b->id }}">{{ $b->title }} ({{ \App\Support\BnNumeral::formatPrice($b->price_bdt) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="promo_type" class="block text-xs font-bold text-navy mb-1">{{ __('author.promotions.type_label') }}</label>
                    <select id="promo_type" name="type" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        <option value="discount">{{ __('author.promotions.type_discount') }}</option>
                        <option value="free_days">{{ __('author.promotions.type_free_days') }}</option>
                    </select>
                </div>
                <div>
                    <label for="discount_percent" class="block text-xs font-bold text-navy mb-1">{{ __('author.promotions.discount_percent') }}</label>
                    <input id="discount_percent" type="number" min="5" max="90" name="discount_percent" value="{{ old('discount_percent', 20) }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="starts_at" class="block text-xs font-bold text-navy mb-1">{{ __('author.promotions.starts_at') }}</label>
                    <input id="starts_at" type="datetime-local" name="starts_at" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="ends_at" class="block text-xs font-bold text-navy mb-1">{{ __('author.promotions.ends_at') }}</label>
                    <input id="ends_at" type="datetime-local" name="ends_at" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold cursor-pointer">
                {{ __('author.promotions.create_btn') }}
            </button>
        </form>

        @if ($promotions->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">{{ __('author.promotions.empty') }}</div>
        @else
            <div class="space-y-3">
                @foreach ($promotions as $promo)
                    <div class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="font-bold text-navy">{{ $promo->book?->title }} — {{ strtoupper($promo->type) }}</p>
                            <p class="text-xs text-navy/75">
                                {{ $promo->starts_at?->format('d M Y H:i') }} → {{ $promo->ends_at?->format('d M Y H:i') }}
                                · Status: <strong>{{ strtoupper($promo->status) }}</strong>
                            </p>
                        </div>
                        @if (in_array($promo->status, ['scheduled', 'active'], true))
                            <form method="POST" action="{{ route('author.promotions.cancel', $promo) }}">
                                @csrf
                                <button type="submit" class="min-h-11 px-4 rounded-xl border border-red-300 bg-red-50 text-red-800 text-xs font-semibold cursor-pointer">
                                    {{ __('author.promotions.cancel_btn') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
