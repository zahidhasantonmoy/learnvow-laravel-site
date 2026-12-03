<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড রিসেট' : 'Reset Password' }} — {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col justify-between">
    <header class="border-b border-border-warm bg-paper-alt">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-lg text-brand-deep">
                <span>{{ __('learnvow.brand') }}</span>
                <span class="text-xs font-medium text-brand bg-brand-soft px-2 py-0.5 rounded-full">{{ __('learnvow.tagline_bn') }}</span>
            </a>
            <a href="{{ route('login') }}" class="min-h-11 px-4 inline-flex items-center rounded-lg border border-border-warm bg-surface text-sm font-medium text-navy">
                {{ app()->getLocale() === 'bn' ? 'লগইনে ফিরুন' : 'Back to Login' }}
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <section class="w-full max-w-md bg-surface border border-border-warm rounded-2xl p-6 sm:p-8 shadow-sm space-y-5">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-brand-deep">
                    {{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড ভুলে গেছেন?' : 'Forgot your password?' }}
                </h1>
                <p class="text-sm text-navy/80">
                    {{ app()->getLocale() === 'bn'
                        ? 'আপনার নিবন্ধিত ইমেইল দিন — আমরা এককালীন পাসওয়ার্ড রিসেট লিংক পাঠাব।'
                        : 'Enter your registered email address and we will send a single-use password reset link.' }}
                </p>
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

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="reset-email" class="block text-sm font-medium text-navy mb-1">
                        {{ __('auth.ui.email_label') }}
                    </label>
                    <input id="reset-email" name="email" type="email" required autofocus value="{{ old('email') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                </div>
                <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold transition cursor-pointer">
                    {{ app()->getLocale() === 'bn' ? 'রিসেট লিংক পাঠান' : 'Email Password Reset Link' }}
                </button>
            </form>
        </section>
    </main>

    <footer class="border-t border-border-warm py-4 text-center text-xs text-navy/70">
        {{ __('learnvow.footer.copyright', ['year' => now()->year]) }}
    </footer>
</body>
</html>
