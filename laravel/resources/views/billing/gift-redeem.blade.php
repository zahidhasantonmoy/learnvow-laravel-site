@extends('layouts.app', ['title' => __('billing.gift.redeem_title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-lg mx-auto px-4 sm:px-6 py-12 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('billing.gift.redeem_title') }}</h1>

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
    </div>
@endsection
