<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth.ui.become_author_title') }} — {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col justify-between">
    <header class="border-b border-border-warm bg-paper-alt">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-lg text-brand-deep">
                <span>{{ __('learnvow.brand') }}</span>
                <span class="text-xs font-medium text-brand bg-brand-soft px-2 py-0.5 rounded-full">{{ __('learnvow.tagline_bn') }}</span>
            </a>

            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('locale.switch') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">
                    <input type="hidden" name="redirect" value="/become-author">
                    <button type="submit" class="min-h-12 px-4 rounded-lg border border-border-warm bg-surface text-sm font-medium text-navy">
                        {{ app()->getLocale() === 'bn' ? __('learnvow.nav.language_en') : __('learnvow.nav.language_bn') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-12 px-4 rounded-lg border border-border-warm bg-surface text-sm font-medium text-navy">
                        Log out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-2xl w-full mx-auto px-4 py-10">
        <section class="bg-surface border border-border-warm rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-brand-deep">{{ __('auth.ui.become_author_title') }}</h1>
                <p class="text-sm text-navy/80">{{ __('auth.ui.become_author_subtitle') }}</p>
            </div>

            @if (session('status'))
                <div role="status" class="rounded-xl bg-brand-soft border border-brand/20 px-4 py-3 text-sm text-brand-deep">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($author && $author->status === 'approved')
                <div class="rounded-xl bg-brand-soft border border-brand/25 p-5 text-brand-deep space-y-1">
                    <p class="font-semibold">{{ __('auth.ui.approved_notice') }}</p>
                    <p class="text-sm">{{ $author->pen_name }} · {{ $author->revenue_share_pct }}%</p>
                </div>
            @elseif ($author && $author->status === 'pending')
                <div class="rounded-xl bg-amber-50 border border-amber-300 p-5 text-amber-900 space-y-1">
                    <p class="font-semibold">{{ __('auth.ui.pending_notice') }}</p>
                    <p class="text-sm">{{ $author->pen_name }}</p>
                </div>
            @else
                @if ($author && $author->status === 'rejected')
                    <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                        <p class="font-medium">{{ __('auth.ui.rejected_notice') }}</p>
                        @if ($author->rejection_reason)
                            <p class="mt-1">{{ $author->rejection_reason }}</p>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('author.apply.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="pen_name" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.pen_name_label') }}</label>
                        <input id="pen_name" name="pen_name" type="text" required value="{{ old('pen_name', $author?->pen_name) }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                    </div>

                    <div>
                        <label for="pen_name_en" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.pen_name_en_label') }}</label>
                        <input id="pen_name_en" name="pen_name_en" type="text" value="{{ old('pen_name_en', $author?->pen_name_en) }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                    </div>

                    <div>
                        <label for="bio" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.bio_label') }}</label>
                        <textarea id="bio" name="bio" rows="4" required class="w-full px-4 py-3 rounded-xl border border-border-warm bg-paper text-navy">{{ old('bio', $author?->bio) }}</textarea>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="bkash_number" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.bkash_label') }}</label>
                            <input id="bkash_number" name="bkash_number" type="tel" required placeholder="017XXXXXXXX" value="{{ old('bkash_number') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                        </div>
                        <div>
                            <label for="nid_number" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.nid_label') }}</label>
                            <input id="nid_number" name="nid_number" type="text" value="{{ old('nid_number') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                        </div>
                    </div>

                    <div>
                        <label for="id_document" class="block text-sm font-medium text-navy mb-1">
                            {{ __('auth.ui.id_doc_label') }} <span class="text-red-600" aria-hidden="true">*</span>
                        </label>
                        <input id="id_document" name="id_document" type="file" required accept=".jpg,.jpeg,.png,.pdf" class="w-full min-h-12 px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                        <p class="mt-1 text-xs text-navy/70">
                            {{ app()->getLocale() === 'bn' ? 'আবশ্যিক — JPG, PNG অথবা PDF ফাইল আপলোড করুন (সর্বোচ্চ ৫ MB)।' : 'Required — JPG, PNG, or PDF (max 5 MB).' }}
                        </p>
                    </div>

                    <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold transition cursor-pointer">
                        {{ __('auth.ui.submit_application') }}
                    </button>
                </form>
            @endif
        </section>
    </main>

    <footer class="border-t border-border-warm py-4 text-center text-xs text-navy/70">
        {{ __('learnvow.footer.copyright', ['year' => now()->year]) }}
    </footer>
</body>
</html>
