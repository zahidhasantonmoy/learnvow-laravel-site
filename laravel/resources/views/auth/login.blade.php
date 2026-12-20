@php
    $otpPhone = old('phone', session('otp_phone'));
    $hasOtpSent = is_string(session('otp_phone')) && session('otp_phone') !== '';
    $cooldownUntil = (int) session('otp_cooldown_until', 0);
    $cooldownRemaining = max(0, $cooldownUntil - now()->timestamp);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth.ui.login_title') }} — {{ __('learnvow.brand') }}</title>
    <meta name="theme-color" content="#0F5C73">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --color-brand: #0F5C73;
            --color-brand-deep: #0B4759;
            --color-brand-soft: #E6F3F7;
            --color-amber: #5B6AD0;
            --color-amber-soft: #EEF0FB;
            --color-cta: #0F5C73;
            --color-cta-hover: #0B4759;
            --color-paper: #F6F8FA;
            --color-paper-alt: #EDF2F6;
            --color-surface: #FFFFFF;
            --color-navy: #111827;
            --color-navy-muted: #526071;
            --color-border-warm: #DCE4EC;
        }
        html, body, .bg-paper { background-color: #F6F8FA !important; color: #111827; }
        .bg-paper-alt { background-color: #EDF2F6 !important; }
        .bg-surface { background-color: #FFFFFF !important; }
        .border-border-warm { border-color: #DCE4EC !important; }
        .text-brand { color: #0F5C73 !important; }
        .text-brand-deep { color: #0B4759 !important; }
        .bg-brand, .bg-cta { background-color: #0F5C73 !important; }
        .bg-brand-deep, .bg-cta-hover { background-color: #0B4759 !important; }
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

            <form method="POST" action="{{ route('locale.switch') }}" class="inline-flex">
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">
                <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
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

            @if (! $hasOtpSent)
                {{-- Step 1: Single Phone Number Input to Request OTP (GUEST-009) --}}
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
                            value="{{ $otpPhone }}"
                            class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                        >
                    </div>
                    <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold transition cursor-pointer">
                        {{ __('auth.ui.send_otp') }}
                    </button>
                </form>
            @else
                {{-- Step 2: Verify OTP (phone carried from Step 1; no duplicate phone input) --}}
                <div class="rounded-xl bg-paper-alt border border-border-warm px-4 py-3 flex items-center justify-between gap-2 text-sm">
                    <div>
                        <span class="text-navy/70">{{ app()->getLocale() === 'bn' ? 'OTP পাঠানো হয়েছে:' : 'Code sent to:' }}</span>
                        <strong class="font-mono text-navy ml-1">{{ session('otp_phone') }}</strong>
                    </div>
                    <a href="{{ route('login', ['change_phone' => 1]) }}" class="text-xs font-semibold text-brand hover:underline shrink-0">
                        {{ app()->getLocale() === 'bn' ? 'নম্বর বদলান' : 'Change number' }}
                    </a>
                </div>

                <form method="POST" action="{{ route('login.otp.verify') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="phone" value="{{ session('otp_phone') }}">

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
                            autofocus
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

                {{-- Resend OTP with 60s cooldown timer (GUEST-010) --}}
                <form method="POST" action="{{ route('login.otp') }}" class="pt-1">
                    @csrf
                    <input type="hidden" name="phone" value="{{ session('otp_phone') }}">
                    <button
                        id="resend-otp-btn"
                        type="submit"
                        data-cooldown="{{ $cooldownRemaining }}"
                        @disabled($cooldownRemaining > 0)
                        class="w-full min-h-11 px-4 rounded-xl border border-border-warm bg-paper-alt text-xs font-semibold text-navy disabled:opacity-50 cursor-pointer disabled:cursor-not-allowed"
                    >
                        @if ($cooldownRemaining > 0)
                            {{ app()->getLocale() === 'bn' ? "পুনরায় OTP পাঠান ({$cooldownRemaining}s)" : "Resend OTP ({$cooldownRemaining}s)" }}
                        @else
                            {{ app()->getLocale() === 'bn' ? 'পুনরায় OTP পাঠান' : 'Resend OTP' }}
                        @endif
                    </button>
                </form>
                <script>
                    (function () {
                        const btn = document.getElementById('resend-otp-btn');
                        if (!btn) return;
                        let sec = parseInt(btn.dataset.cooldown || '0', 10);
                        const isBn = document.documentElement.lang === 'bn';
                        if (sec > 0) {
                            const timer = setInterval(() => {
                                sec -= 1;
                                if (sec <= 0) {
                                    clearInterval(timer);
                                    btn.disabled = false;
                                    btn.textContent = isBn ? 'পুনরায় OTP পাঠান' : 'Resend OTP';
                                } else {
                                    btn.textContent = isBn ? `পুনরায় OTP পাঠান (${sec}s)` : `Resend OTP (${sec}s)`;
                                }
                            }, 1000);
                        }
                    })();
                </script>
            @endif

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
                            <div class="flex items-center justify-between mb-1">
                                <label for="login-password" class="block text-sm font-medium text-navy">{{ __('auth.ui.password_label') }}</label>
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand hover:underline">
                                    {{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড ভুলে গেছেন?' : 'Forgot password?' }}
                                </a>
                            </div>
                            <input id="login-password" name="password" type="password" required class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-surface text-navy">
                        </div>
                        <button type="submit" class="w-full min-h-12 px-4 rounded-xl bg-navy text-white font-semibold transition cursor-pointer">
                            {{ __('auth.ui.email_login_btn') }}
                        </button>
                    </form>
                </details>

                <details class="rounded-xl border border-border-warm bg-paper-alt p-4">
                    <summary class="cursor-pointer text-sm font-medium text-brand-deep select-none">
                        {{ app()->getLocale() === 'bn' ? 'ইমেইল দিয়ে নতুন অ্যাকাউন্ট খুলুন' : 'Create a new account with Email' }}
                    </summary>
                    <form method="POST" action="{{ route('register.email') }}" class="space-y-3 mt-4">
                        @csrf
                        <div>
                            <label for="reg-name" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.full_name_required') }}</label>
                            <input id="reg-name" name="name" type="text" required value="{{ old('name') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-surface text-navy">
                        </div>
                        <div>
                            <label for="reg-email" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.email_label') }}</label>
                            <input id="reg-email" name="email" type="email" required value="{{ old('email') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-surface text-navy">
                        </div>
                        <div>
                            <label for="reg-password" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.password_label') }}</label>
                            <input id="reg-password" name="password" type="password" required minlength="8" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-surface text-navy">
                        </div>
                        <div>
                            <label for="reg-password-confirm" class="block text-sm font-medium text-navy mb-1">
                                {{ app()->getLocale() === 'bn' ? 'পাসওয়ার্ড নিশ্চিত করুন' : 'Confirm Password' }}
                            </label>
                            <input id="reg-password-confirm" name="password_confirmation" type="password" required minlength="8" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-surface text-navy">
                        </div>
                        <button type="submit" class="w-full min-h-12 px-4 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                            {{ app()->getLocale() === 'bn' ? 'অ্যাকাউন্ট তৈরি করুন' : 'Create Account' }}
                        </button>
                    </form>
                </details>
            </div>
        </section>
    </main>

    <footer class="border-t border-border-warm py-4 text-center text-xs text-navy/70">
        {{ __('learnvow.footer.copyright', ['year' => app()->getLocale() === 'bn' ? \App\Support\BnNumeral::convert((string) now()->year) : now()->year]) }}
    </footer>
</body>
</html>
