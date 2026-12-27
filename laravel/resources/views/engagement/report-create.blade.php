@extends('layouts.app', ['title' => __('engagement.report.title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="space-y-2">
            <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand-deep">
                {{ __('engagement.report.sla_badge') }}
            </span>
            <h1 class="font-serif text-3xl font-bold text-navy">{{ __('engagement.report.title') }}</h1>
            <p class="text-sm text-navy/75">{{ __('engagement.report.subtitle') }}</p>
            <a href="{{ route('reports.index') }}" class="lv-tap text-sm font-semibold text-brand-deep underline underline-offset-4 hover:text-brand">
                {{ __('engagement.report.index_title') }} &rarr;
            </a>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-2xl border border-brand bg-brand-soft px-5 py-4 text-sm font-medium text-brand-deep flex flex-wrap items-center justify-between gap-3">
                <span>{{ session('status') }}</span>
                <a href="{{ route('reports.index') }}" class="font-bold underline underline-offset-4 hover:text-brand shrink-0">
                    {{ __('engagement.report.index_title') }} →
                </a>
            </div>
        @endif

        <form method="POST" action="{{ route('reports.store') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-5 shadow-xs">
            @csrf

            <div>
                <label for="book_id" class="block text-sm font-semibold text-navy mb-1.5">{{ __('engagement.report.book_label') }}</label>
                <select id="book_id" name="book_id" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    <option value="">{{ __('engagement.report.book_placeholder') }}</option>
                    @foreach ($books as $book)
                        <option value="{{ $book->id }}" @selected((int) old('book_id', $selectedBook?->id) === $book->id)>
                            {{ $book->title }}
                        </option>
                    @endforeach
                </select>
                @error('book_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="reason" class="block text-sm font-semibold text-navy mb-1.5">{{ __('engagement.report.reason_label') }}</label>
                <select id="reason" name="reason" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    <option value="copyright" @selected(old('reason') === 'copyright')>{{ __('engagement.report.reasons.copyright') }}</option>
                    <option value="abuse" @selected(old('reason') === 'abuse')>{{ __('engagement.report.reasons.abuse') }}</option>
                    <option value="inappropriate" @selected(old('reason') === 'inappropriate')>{{ __('engagement.report.reasons.inappropriate') }}</option>
                    <option value="typo" @selected(old('reason') === 'typo')>{{ __('engagement.report.reasons.typo') }}</option>
                    <option value="other" @selected(old('reason') === 'other')>{{ __('engagement.report.reasons.other') }}</option>
                </select>
                @error('reason')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="details" class="block text-sm font-semibold text-navy mb-1.5">{{ __('engagement.report.details_label') }}</label>
                <textarea id="details" name="details" rows="5" required minlength="15" maxlength="2000" placeholder="{{ __('engagement.report.details_placeholder') }}" class="w-full p-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">{{ old('details') }}</textarea>
                @error('details')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="evidence_url" class="block text-sm font-semibold text-navy mb-1.5">{{ __('engagement.report.evidence_label') }}</label>
                <input id="evidence_url" name="evidence_url" type="url" value="{{ old('evidence_url') }}" placeholder="https://..." class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                @error('evidence_url')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-border-warm">
                <span class="text-xs text-navy/65">{{ __('engagement.report.sla_note') }}</span>
                <button type="submit" class="min-h-12 px-6 rounded-full bg-brand hover:bg-brand-deep text-white text-sm font-semibold shadow-xs cursor-pointer transition">
                    {{ __('engagement.report.submit_btn') }}
                </button>
            </div>
        </form>
    </div>
@endsection
