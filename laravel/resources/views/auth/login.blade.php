<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth.ui.login_title') }} — {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col justify-between">
    <header class="border-b border-border-warm bg-paper-alt">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-lg text-brand-deep">
                <span>{{ __('learnvow.brand') }}</span>
                <span class="text-xs font-medium text-brand bg-brand-soft px-2 py-0.5 rounded-full">{{ __('learnvow.tagline_bn') }}</span>
            </a>

            <form method="POST" action="{{ route('locale.switch') }}" class="inline-flex">
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">
                <input type="hidden" name="redirect" value="/login">
                <button type="submit" class="min-h-12 px-4 rounded-lg border border-border-warm bg-surface text-sm font-medium text-navy hover:bg-surface-muted transition">
                    {{ app()->getLocale() === 'bn' ? __('learnvow.nav.language_en') : __('learnvow.nav.language_bn') }}
                </button>
            </form>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <section class="w-full max-w-md bg-surface border border-border-warm rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-brand-deep">{{ __('auth.ui.login_title') }}</h1>
                <p class="text-sm text-navy/80">{{ __('auth.ui.login_subtitle') }}</p>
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

            {{-- Step 1: Request Phone OTP --}}
            <form method="POST" action="{{ route('login.otp') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="otp-phone" class="block text-sm font-medium text-navy mb-1">
                        {{ __('auth.ui.phone_label') }}
                    </label>
                    <input
                        id="otp-phone"
                        name="phone"
                        type="tel"
                        required
                        autocomplete="tel"
                        placeholder="{{ __('auth.ui.phone_placeholder') }}"
                        value="{{ old('phone', session('otp_phone')) }}"
                        class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                    >
                </div>
                <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold transition cursor-pointer">
                    {{ __('auth.ui.send_otp') }}
                </button>
            </form>

            {{-- Step 2: Verify Phone OTP --}}
            <form method="POST" action="{{ route('login.otp.verify') }}" class="space-y-4 pt-4 border-t border-border-warm">
                @csrf
                <div>
                    <label for="verify-phone" class="block text-sm font-medium text-navy mb-1">
                        {{ __('auth.ui.phone_label') }}
                    </label>
                    <input
                        id="verify-phone"
                        name="phone"
                        type="tel"
                        required
                        value="{{ old('phone', session('otp_phone')) }}"
                        placeholder="{{ __('auth.ui.phone_placeholder') }}"
                        class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                    >
                </div>
                <div>
                    <label for="verify-code" class="block text-sm font-medium text-navy mb-1">
                        {{ __('auth.ui.otp_label') }}
                    </label>
                    <input
                        id="verify-code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        required
                        placeholder="{{ __('auth.ui.otp_placeholder') }}"
                        class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy tracking-widest focus:outline-none focus:ring-2 focus:ring-brand"
                    >
                </div>
                <div>
                    <label for="verify-name" class="block text-sm font-medium text-navy mb-1">
                        {{ __('auth.ui.name_label') }}
                    </label>
                    <input
                        id="verify-name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                    >
                </div>
                @if (\App\Support\FeatureFlag::enabled('referrals'))
                    <div>
                        <label for="verify-referral" class="block text-sm font-medium text-navy mb-1">
                            {{ __('engagement.referrals.code_input_label') }}
                        </label>
                        <input
                            id="verify-referral"
                            name="referral_code"
                            type="text"
                            maxlength="24"
                            value="{{ old('referral_code', request('ref')) }}"
                            placeholder="LVREF-XXXXXX"
                            class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper font-mono uppercase text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                        >
                    </div>
                @endif
                <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                    {{ __('auth.ui.verify_otp') }}
                </button>
            </form>

            {{-- Optional Alternates: Google & Email + Password --}}
            <div class="pt-4 border-t border-border-warm space-y-3">
                <p class="text-xs text-center uppercase tracking-wider text-navy/60">{{ __('auth.ui.or_continue') }}</p>

                <a href="{{ route('auth.google.redirect') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper-alt hover:bg-surface-muted text-navy font-medium flex items-center justify-center gap-2 transition">
                    <span>{{ __('auth.ui.google_login') }}</span>
                </a>

                <details class="rounded-xl border border-border-warm bg-paper-alt p-4">
                    <summary class="cursor-pointer text-sm font-medium text-brand-deep select-none">
                        {{ __('auth.ui.email_toggle') }}
                    </summary>
                    <form method="POST" action="{{ route('login.email') }}" class="space-y-3 mt-4">
                        @csrf
                        <div>
                            <label for="login-email" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.email_label') }}</label>
                            <input id="login-email" name="email" type="email" required value="{{ old('email') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-surface text-navy">
                        </div>
                        <div>
                            <label for="login-password" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.password_label') }}</label>
                            <input id="login-password" name="password" type="password" required class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-surface text-navy">
                        </div>
                        <button type="submit" class="w-full min-h-12 px-4 rounded-xl bg-navy text-white font-semibold transition cursor-pointer">
                            {{ __('auth.ui.email_login_btn') }}
                        </button>
                    </form>
                </details>
            </div>
        </section>
    </main>

    <footer class="border-t border-border-warm py-4 text-center text-xs text-navy/70">
        {{ __('learnvow.footer.copyright', ['year' => now()->year]) }}
    </footer>
</body>
</html>
