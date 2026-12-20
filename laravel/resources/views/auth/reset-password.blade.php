<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ app()->getLocale() === 'bn' ? 'নতুন পাসওয়ার্ড সেট করুন' : 'Set New Password' }} — {{ __('learnvow.brand') }}</title>
    <meta name="theme-color" content="#0F5C73">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --color-brand: #0F5C73;
            --color-brand-deep: #0B4759;
            --color-brand-soft: #E6F3F7;
            --color-cta: #0F5C73;
            --color-cta-hover: #0B4759;
            --color-paper: #F6F8FA;
            --color-paper-alt: #EDF2F6;
            --color-surface: #FFFFFF;
            --color-navy: #111827;
            --color-border-warm: #DCE4EC;
        }
        html, body, .bg-paper { background-color: #F6F8FA !important; color: #111827; }
        .bg-paper-alt { background-color: #EDF2F6 !important; }
        .bg-surface { background-color: #FFFFFF !important; }
        .border-border-warm { border-color: #DCE4EC !important; }
        .text-brand { color: #0F5C73 !important; }
        .text-brand-deep { color: #0B4759 !important; }
        .bg-brand, .bg-cta { background-color: #0F5C73 !important; }
        .bg-brand-soft { background-color: #E6F3F7 !important; }
    </style>
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col justify-between">
    <header class="border-b border-border-warm bg-surface/95 backdrop-blur">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-lg text-brand-deep">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" class="shrink-0">
                    <path d="M5 3.5A1.5 1.5 0 0 1 6.5 2H15l5 5v13.5a1.5 1.5 0 0 1-1.5 1.5h-12A1.5 1.5 0 0 1 5 20.5v-17Z" fill="#E6F3F7" stroke="#0F5C73" stroke-width="1.75" stroke-linejoin="round"/>
                    <path d="M15 2v4a1 1 0 0 0 1 1h4" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9 12.5l2.2 2.2L15.5 10" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ __('learnvow.brand') }}</span>
                <span class="hidden sm:inline-flex text-xs font-medium text-brand bg-brand-soft px-2 py-0.5 rounded-full">{{ __('learnvow.tagline_bn') }}</span>
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <section class="w-full max-w-md bg-surface border border-border-warm rounded-2xl p-6 sm:p-8 shadow-sm space-y-5">
            <h1 class="text-2xl font-bold text-brand-deep">
                {{ app()->getLocale() === 'bn' ? 'নতুন পাসওয়ার্ড সেট করুন' : 'Choose a New Password' }}
            </h1>

            @if ($errors->any())
                <div role="alert" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.email_label') }}</label>
                    <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email', $email) }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-navy mb-1">
                        {{ app()->getLocale() === 'bn' ? 'নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)' : 'New Password (min 8 characters)' }}
                    </label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-navy mb-1">
                        {{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড নিশ্চিত করুন' : 'Confirm Password' }}
                    </label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                </div>

                <button type="submit" class="w-full min-h-12 px-5 rounded-full bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                    {{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড পরিবর্তন করুন' : 'Reset Password' }}
                </button>
                <div class="text-center pt-1">
                    <a href="{{ url('/' . (app()->getLocale() === 'bn' ? 'bn' : 'en') . '/login') }}" class="min-h-11 px-3 inline-flex items-center text-sm font-semibold text-brand hover:underline">
                        ← {{ app()->getLocale() === 'bn' ? 'লগইনে ফিরে যান' : 'Back to Login' }}
                    </a>
                </div>
            </form>
        </section>
    </main>

    <footer class="border-t border-border-warm py-4 text-center text-xs text-navy/70">
        {{ __('learnvow.footer.copyright', ['year' => now()->year]) }}
    </footer>
</body>
</html>
