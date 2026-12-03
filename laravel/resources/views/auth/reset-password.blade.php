<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ app()->getLocale() === 'bn' ? 'নতুন পাসওয়ার্ড সেট করুন' : 'Set New Password' }} — {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col justify-between">
    <header class="border-b border-border-warm bg-paper-alt">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-lg text-brand-deep">
                <span>{{ __('learnvow.brand') }}</span>
                <span class="text-xs font-medium text-brand bg-brand-soft px-2 py-0.5 rounded-full">{{ __('learnvow.tagline_bn') }}</span>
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
                    <input id="email" name="email" type="email" required value="{{ old('email', $email) }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-navy mb-1">
                        {{ app()->getLocale() === 'bn' ? 'নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)' : 'New Password (min 8 characters)' }}
                    </label>
                    <input id="password" name="password" type="password" required minlength="8" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-navy mb-1">
                        {{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড নিশ্চিত করুন' : 'Confirm Password' }}
                    </label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy">
                </div>

                <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                    {{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড পরিবর্তন করুন' : 'Reset Password' }}
                </button>
            </form>
        </section>
    </main>

    <footer class="border-t border-border-warm py-4 text-center text-xs text-navy/70">
        {{ __('learnvow.footer.copyright', ['year' => now()->year]) }}
    </footer>
</body>
</html>
