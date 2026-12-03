@extends('layouts.app', ['title' => __('author.nav.settings').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    @php
        $rawBkash = (string) ($author->bkash_number ?? '');
        $maskedBkash = strlen($rawBkash) >= 6
            ? substr($rawBkash, 0, 3).'•••••'.substr($rawBkash, -3)
            : ($rawBkash !== '' ? '••••' : 'Not set');
    @endphp

    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.settings') }}</h1>

        @include('author._nav')

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('author.settings.update') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-serif text-xl font-bold text-brand-deep">Public Author Profile</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pen_name" class="block text-xs font-bold text-navy mb-1">Pen Name (Bengali / Primary)</label>
                    <input id="pen_name" type="text" name="pen_name" value="{{ old('pen_name', $author->pen_name) }}" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="pen_name_en" class="block text-xs font-bold text-navy mb-1">Pen Name (English, optional)</label>
                    <input id="pen_name_en" type="text" name="pen_name_en" value="{{ old('pen_name_en', $author->pen_name_en) }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>
            <div>
                <label for="bio" class="block text-xs font-bold text-navy mb-1">Author Bio</label>
                <textarea id="bio" name="bio" rows="4" class="w-full px-3.5 py-2.5 rounded-xl border border-border-warm bg-paper text-sm">{{ old('bio', $author->bio) }}</textarea>
            </div>
            <button type="submit" class="min-h-11 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                Save Profile
            </button>
        </form>

        <form method="POST" action="{{ route('author.settings.bkash') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <h2 class="font-serif text-xl font-bold text-brand-deep">Payout bKash Number</h2>
                <p class="text-xs text-navy/75 mt-1">
                    Saved bKash number (masked): <strong class="font-mono text-navy">{{ $maskedBkash }}</strong>.
                    Encrypted at rest; changing it requires confirmation and writes an audit log entry.
                </p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="bkash_number" class="block text-xs font-bold text-navy mb-1">New bKash Number <span class="text-red-600">*</span></label>
                    <input id="bkash_number" type="tel" name="bkash_number" placeholder="017XXXXXXXX" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="bkash_number_confirmation" class="block text-xs font-bold text-navy mb-1">Confirm bKash Number <span class="text-red-600">*</span></label>
                    <input id="bkash_number_confirmation" type="tel" name="bkash_number_confirmation" placeholder="017XXXXXXXX" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs text-navy cursor-pointer">
                <input type="checkbox" name="confirm_bkash_change" value="1" required class="accent-brand">
                <span>I confirm this bKash number belongs to me and should be used for future payouts.</span>
            </label>
            <button type="submit" class="min-h-11 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold cursor-pointer">
                Update bKash Number
            </button>
        </form>
    </div>
@endsection
