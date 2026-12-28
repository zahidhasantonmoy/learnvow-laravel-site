@php
    $locale = app()->getLocale() === 'bn' ? 'bn' : 'en';
    $localePrefix = '/' . $locale;
    $otpPhone = old('phone', session('otp_phone'));
    $hasOtpSent = is_string(session('otp_phone')) && session('otp_phone') !== '';
    $cooldownUntil = (int) session('otp_cooldown_until', 0);
    $cooldownRemaining = max(0, $cooldownUntil - now()->timestamp);
    // Tab order: explicit hidden auth_tab from the submitted form wins (so Register
    // validation errors stay on Register even though Laravel strips password_confirmation
    // from flashed old() input), then ?tab= query param, then OTP as default.
    $requestedTab = (string) request()->query('tab', '');
    $submittedTab = (string) old('auth_tab', '');
    $defaultTab = in_array($submittedTab, ['otp', 'email', 'register'], true)
        ? $submittedTab
        : (old('password_confirmation') !== null
            ? 'register'
            : ($errors->has('email') || ($errors->has('password') && old('email'))
                ? 'email'
                : (in_array($requestedTab, ['otp', 'email', 'register'], true) ? $requestedTab : 'otp')));
    $yearDisplay = $locale === 'bn' ? \App\Support\BnNumeral::convert((string) now()->year) : now()->year;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth.ui.login_title') }} — {{ __('learnvow.brand') }}</title>
    <meta name="theme-color" content="#0F5C73">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --color-brand: #0F5C73;
            --color-brand-deep: #0B4759;
            --color-brand-soft: #E6F3F7;
            --color-periwinkle: #5B6AD0;
            --color-periwinkle-soft: #EEF0FB;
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
        .bg-brand:hover, .bg-cta:hover { background-color: #0B4759 !important; }
        .bg-brand-deep { background-color: #0B4759 !important; }
        .bg-brand-soft { background-color: #E6F3F7 !important; }
        .auth-split-grid { display: grid; grid-template-columns: 1fr; }
        .auth-benefits-panel { display: none; }
        @media (min-width: 768px) {
            .auth-split-grid { grid-template-columns: 5fr 7fr; }
            .auth-benefits-panel { display: flex; }
        }
        .auth-tab-btn.is-active {
            background-color: #FFFFFF;
            color: #0B4759;
            border: 1px solid #DCE4EC;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(15, 92, 115, 0.06);
        }
        .auth-tab-btn:not(.is-active) {
            color: #526071;
            border: 1px solid transparent;
            font-weight: 500;
        }
        .auth-tab-panel { display: none; }
        .auth-tab-panel.is-active { display: block; }
    </style>
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col justify-between">
    <header class="border-b border-border-warm bg-surface/95 backdrop-blur">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ url($localePrefix) }}" class="flex items-center gap-2 font-bold text-lg text-brand-deep min-h-11">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" class="shrink-0">
                    <path d="M5 3.5A1.5 1.5 0 0 1 6.5 2H15l5 5v13.5a1.5 1.5 0 0 1-1.5 1.5h-12A1.5 1.5 0 0 1 5 20.5v-17Z" fill="#E6F3F7" stroke="#0F5C73" stroke-width="1.75" stroke-linejoin="round"/>
                    <path d="M15 2v4a1 1 0 0 0 1 1h4" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9 12.5l2.2 2.2L15.5 10" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ __('learnvow.brand') }}</span>
                @if ($locale === 'bn')
                    <span class="hidden sm:inline-flex text-xs font-medium text-brand bg-brand-soft px-2 py-0.5 rounded-full">{{ __('learnvow.tagline_bn') }}</span>
                @endif
            </a>

            <div class="flex items-center gap-2">
                <a href="{{ url($localePrefix) }}" class="hidden sm:inline-flex min-h-11 px-4 items-center rounded-lg border border-border-warm bg-surface text-sm font-medium text-navy hover:bg-paper-alt transition">
                    ← {{ $locale === 'bn' ? 'হোম' : 'Home' }}
                </a>
                <form method="POST" action="{{ route('locale.switch') }}" class="inline-flex">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $locale === 'bn' ? 'en' : 'bn' }}">
                    <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                    <button type="submit" class="min-h-11 px-4 rounded-lg border border-border-warm bg-surface text-sm font-medium text-navy hover:bg-paper-alt transition cursor-pointer">
                        {{ $locale === 'bn' ? __('learnvow.nav.language_en') : __('learnvow.nav.language_bn') }}
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-8 sm:py-12">
        <section class="w-full max-w-4xl bg-surface border border-border-warm rounded-2xl overflow-hidden shadow-sm auth-split-grid">
            <aside class="auth-benefits-panel bg-paper-alt border-r border-border-warm p-8 flex-col justify-between gap-6">
                <div class="space-y-4">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold" style="background-color: #EEF0FB; color: #3E4BB3;">
                        {{ $locale === 'bn' ? 'লার্নভাউ অ্যাকাউন্ট' : 'One LearnVow Account' }}
                    </span>
                    <h2 class="font-serif text-2xl font-bold text-brand-deep leading-snug">
                        {{ $locale === 'bn' ? 'পাঠক, লেখক ও সবার জন্য একটি শান্ত পড়ার ঠিকানা' : 'One account for Readers, Authors & staff' }}
                    </h2>
                    <p class="text-sm text-navy/80 leading-relaxed">
                        {{ $locale === 'bn'
                            ? 'পাসওয়ার্ড ছাড়াই ফোন ও OTP দিয়ে কয়েক সেকেন্ডে লগইন করুন। আপনার কেনা বই, বুকমার্ক ও পড়ার অগ্রগতি সব ডিভাইসে সিঙ্ক থাকবে।'
                            : 'Sign in in seconds with passwordless Phone + OTP, Email, or Google. Your library, highlights, and reading progress stay synced everywhere.' }}
                    </p>
                </div>

                <ul class="space-y-3 text-sm text-navy/85">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-brand-soft text-brand-deep inline-flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                        <span>{{ $locale === 'bn' ? 'ফ্রি ক্লাসিক ও প্রথম অধ্যায়ের নমুনা তাৎক্ষণিক পড়ুন' : 'Instant access to free classics & sample chapters' }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-brand-soft text-brand-deep inline-flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                        <span>{{ $locale === 'bn' ? 'বিকাশ ও নগদে সহজ পেমেন্ট, কোনো কার্ড লাগবে না' : 'Manual bKash & Nagad checkout — no card needed' }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-brand-soft text-brand-deep inline-flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                        <span>{{ $locale === 'bn' ? 'সর্বোচ্চ ৩টি ডিভাইসে নিরাপদ অফলাইন রিডিং' : 'Secure reading synced across up to 3 devices' }}</span>
                    </li>
                </ul>
            </aside>

            <div class="p-6 sm:p-8 space-y-5 min-w-0">
                <div class="space-y-1.5">
                    @php
                        $subtitleOtp = __('auth.ui.login_subtitle');
                        $subtitleEmail = $locale === 'bn'
                            ? 'আপনার ইমেইল ও পাসওয়ার্ড দিয়ে আপনার লাইব্রেরি ও পড়ার অগ্রগতিতে প্রবেশ করুন।'
                            : 'Sign in with your email and password to access your library and synced progress.';
                        $subtitleRegister = $locale === 'bn'
                            ? 'কয়েক সেকেন্ডে একটি ফ্রি পাঠক অ্যাকাউন্ট তৈরি করুন এবং বই পড়া শুরু করুন।'
                            : 'Create your free LearnVow Reader account in seconds to save books, highlights, and progress.';
                        $activeSubtitle = $defaultTab === 'register'
                            ? $subtitleRegister
                            : ($defaultTab === 'email' ? $subtitleEmail : $subtitleOtp);
                    @endphp
                    <h1 class="font-serif text-2xl font-bold text-brand-deep">{{ __('auth.ui.login_title') }}</h1>
                    <p
                        id="auth-subtitle"
                        class="text-sm text-navy/80"
                        data-subtitle-otp="{{ $subtitleOtp }}"
                        data-subtitle-email="{{ $subtitleEmail }}"
                        data-subtitle-register="{{ $subtitleRegister }}"
                    >{{ $activeSubtitle }}</p>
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

                <div role="tablist" aria-label="{{ $locale === 'bn' ? 'লগইন পদ্ধতি' : 'Authentication methods' }}" class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-paper-alt border border-border-warm">
                    <button
                        type="button"
                        role="tab"
                        data-auth-tab="otp"
                        aria-selected="{{ $defaultTab === 'otp' ? 'true' : 'false' }}"
                        class="auth-tab-btn {{ $defaultTab === 'otp' ? 'is-active' : '' }} min-h-11 px-2 rounded-lg text-xs sm:text-sm transition cursor-pointer"
                    >
                        {{ $locale === 'bn' ? 'ফোন + OTP' : 'Phone + OTP' }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        data-auth-tab="email"
                        aria-selected="{{ $defaultTab === 'email' ? 'true' : 'false' }}"
                        class="auth-tab-btn {{ $defaultTab === 'email' ? 'is-active' : '' }} min-h-11 px-2 rounded-lg text-xs sm:text-sm transition cursor-pointer"
                    >
                        {{ $locale === 'bn' ? 'ইমেইল' : 'Email' }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        data-auth-tab="register"
                        aria-selected="{{ $defaultTab === 'register' ? 'true' : 'false' }}"
                        class="auth-tab-btn {{ $defaultTab === 'register' ? 'is-active' : '' }} min-h-11 px-2 rounded-lg text-xs sm:text-sm transition cursor-pointer"
                    >
                        {{ $locale === 'bn' ? 'নতুন অ্যাকাউন্ট' : 'Register' }}
                    </button>
                </div>

                <div id="auth-panel-otp" role="tabpanel" class="auth-tab-panel {{ $defaultTab === 'otp' ? 'is-active' : '' }} space-y-4">
                    @if (! $hasOtpSent)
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
                                <p class="text-xs text-navy/65 mt-1.5">
                                    {{ $locale === 'bn' ? 'আপনার ফোনে ৬ ডিজিটের SMS কোড পাঠানো হবে।' : 'We will send a 6-digit SMS verification code to your phone.' }}
                                </p>
                            </div>
                            <button type="submit" class="w-full min-h-12 px-5 rounded-full bg-cta hover:bg-cta-hover text-white font-semibold transition cursor-pointer">
                                {{ __('auth.ui.send_otp') }}
                            </button>
                        </form>
                    @else
                        <div class="rounded-xl bg-paper-alt border border-border-warm px-4 py-3 flex items-center justify-between gap-2 text-sm">
                            <div>
                                <span class="text-navy/70">{{ $locale === 'bn' ? 'OTP পাঠানো হয়েছে:' : 'Code sent to:' }}</span>
                                <strong class="font-mono text-navy ml-1">{{ session('otp_phone') }}</strong>
                            </div>
                            <a href="{{ route('login', ['change_phone' => 1]) }}" class="min-h-10 px-2 inline-flex items-center text-xs font-semibold text-brand hover:underline shrink-0">
                                {{ $locale === 'bn' ? 'নম্বর বদলান' : 'Change number' }}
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
                                    autocomplete="one-time-code"
                                    maxlength="6"
                                    required
                                    autofocus
                                    placeholder="{{ __('auth.ui.otp_placeholder') }}"
                                    class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper font-mono text-lg text-center tracking-[0.4em] text-navy focus:outline-none focus:ring-2 focus:ring-brand"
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
                                    autocomplete="name"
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
                            <button type="submit" class="w-full min-h-12 px-5 rounded-full bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                                {{ __('auth.ui.verify_otp') }}
                            </button>
                        </form>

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
                                    {{ $locale === 'bn' ? 'পুনরায় OTP পাঠান (' . \App\Support\BnNumeral::convert((string) $cooldownRemaining) . ' সেকেন্ড)' : "Resend OTP ({$cooldownRemaining}s)" }}
                                @else
                                    {{ $locale === 'bn' ? 'পুনরায় OTP পাঠান' : 'Resend OTP' }}
                                @endif
                            </button>
                        </form>
                    @endif
                </div>

                <div id="auth-panel-email" role="tabpanel" class="auth-tab-panel {{ $defaultTab === 'email' ? 'is-active' : '' }}">
                    <form method="POST" action="{{ route('login.email') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="auth_tab" value="email">
                        <div>
                            <label for="login-email" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.email_label') }}</label>
                            <input id="login-email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1 gap-2">
                                <label for="login-password" class="block text-sm font-medium text-navy">{{ __('auth.ui.password_label') }}</label>
                                <a href="{{ route('password.request') }}" class="min-h-10 px-1 inline-flex items-center text-xs font-semibold text-brand hover:underline">
                                    {{ $locale === 'bn' ? 'পাসওয়ার্ড ভুলে গেছেন?' : 'Forgot password?' }}
                                </a>
                            </div>
                            <div class="relative">
                                <input id="login-password" name="password" type="password" autocomplete="current-password" required class="w-full min-h-12 px-4 pr-16 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                                <button type="button" data-toggle-pw="login-password" class="absolute right-2 top-1/2 -translate-y-1/2 min-h-12 px-2.5 text-xs font-semibold text-brand cursor-pointer">
                                    {{ $locale === 'bn' ? 'দেখুন' : 'Show' }}
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="w-full min-h-12 px-5 rounded-full bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                            {{ __('auth.ui.email_login_btn') }}
                        </button>
                    </form>
                </div>

                <div id="auth-panel-register" role="tabpanel" class="auth-tab-panel {{ $defaultTab === 'register' ? 'is-active' : '' }}">
                    <form method="POST" action="{{ route('register.email') }}" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="auth_tab" value="register">
                        <div>
                            <label for="reg-name" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.full_name_required') }}</label>
                            <input id="reg-name" name="name" type="text" autocomplete="name" required value="{{ old('name') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                        </div>
                        <div>
                            <label for="reg-email" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.email_label') }}</label>
                            <input id="reg-email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                        </div>
                        <div>
                            <label for="reg-password" class="block text-sm font-medium text-navy mb-1">{{ __('auth.ui.password_label') }}</label>
                            <div class="relative">
                                <input id="reg-password" name="password" type="password" autocomplete="new-password" required minlength="8" class="w-full min-h-12 px-4 pr-16 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                                <button type="button" data-toggle-pw="reg-password,reg-password-confirm" class="absolute right-2 top-1/2 -translate-y-1/2 min-h-12 px-2.5 text-xs font-semibold text-brand cursor-pointer">
                                    {{ $locale === 'bn' ? 'দেখুন' : 'Show' }}
                                </button>
                            </div>
                            <p class="text-xs text-navy/65 mt-1">{{ $locale === 'bn' ? 'কমপক্ষে ৮ অক্ষরের পাসওয়ার্ড দিন।' : 'Use at least 8 characters.' }}</p>
                        </div>
                        <div>
                            <label for="reg-password-confirm" class="block text-sm font-medium text-navy mb-1">
                                {{ $locale === 'bn' ? 'পাসওয়ার্ড নিশ্চিত করুন' : 'Confirm Password' }}
                            </label>
                            <input id="reg-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                        </div>
                        <button type="submit" class="w-full min-h-12 px-5 rounded-full bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                            {{ $locale === 'bn' ? 'অ্যাকাউন্ট তৈরি করুন' : 'Create Account' }}
                        </button>
                    </form>
                </div>

                <div class="pt-4 border-t border-border-warm space-y-3">
                    <p class="text-xs text-center uppercase tracking-wider text-navy/60">{{ __('auth.ui.or_continue') }}</p>
                    <a href="{{ route('auth.google.redirect') }}" class="w-full min-h-12 px-4 rounded-full border border-border-warm bg-paper-alt hover:bg-brand-soft text-navy font-medium flex items-center justify-center gap-2 transition">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                        </svg>
                        <span>{{ __('auth.ui.google_login') }}</span>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const isBn = document.documentElement.lang === 'bn';
            const tabButtons = document.querySelectorAll('[data-auth-tab]');
            const tabPanels = document.querySelectorAll('.auth-tab-panel');
            const subtitleEl = document.getElementById('auth-subtitle');

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.dataset.authTab;
                    tabButtons.forEach((b) => {
                        const active = b.dataset.authTab === target;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    tabPanels.forEach((p) => {
                        p.classList.toggle('is-active', p.id === `auth-panel-${target}`);
                    });
                    if (subtitleEl) {
                        const key = target === 'register' ? 'subtitleRegister' : (target === 'email' ? 'subtitleEmail' : 'subtitleOtp');
                        if (subtitleEl.dataset[key]) subtitleEl.textContent = subtitleEl.dataset[key];
                    }
                });
            });

            document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const ids = (btn.dataset.togglePw || '').split(',').filter(Boolean);
                    let revealed = false;
                    ids.forEach((id) => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        const next = el.type === 'password' ? 'text' : 'password';
                        el.type = next;
                        if (next === 'text') revealed = true;
                    });
                    btn.textContent = revealed ? (isBn ? 'লুকান' : 'Hide') : (isBn ? 'দেখুন' : 'Show');
                });
            });

            const resendBtn = document.getElementById('resend-otp-btn');
            if (resendBtn) {
                let sec = parseInt(resendBtn.dataset.cooldown || '0', 10);
                if (sec > 0) {
                    const timer = setInterval(() => {
                        sec -= 1;
                        if (sec <= 0) {
                            clearInterval(timer);
                            resendBtn.disabled = false;
                            resendBtn.textContent = isBn ? 'পুনরায় OTP পাঠান' : 'Resend OTP';
                        } else {
                            resendBtn.textContent = isBn ? `পুনরায় OTP পাঠান (${sec}s)` : `Resend OTP (${sec}s)`;
                        }
                    }, 1000);
                }
            }
        })();
    </script>

    <footer class="border-t border-border-warm py-4 text-center text-xs text-navy/70">
        {{ __('learnvow.footer.copyright', ['year' => $yearDisplay]) }}
    </footer>
</body>
</html>
