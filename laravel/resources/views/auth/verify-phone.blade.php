@php
    $locale = app()->getLocale();
@endphp

@extends('layouts.app', [
    'title' => ($locale === 'bn' ? 'ফোন নম্বর ভেরিফাই করুন' : 'Verify Your Phone Number') . ' | ' . __('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-lg mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 shadow-sm space-y-6">
            <div class="space-y-2">
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-brand-soft text-brand-deep">
                    {{ $locale === 'bn' ? 'পেমেন্টের আগে ফোন ভেরিফিকেশন আবশ্যক' : 'Phone Verification Required for Purchases' }}
                </span>
                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-brand-deep">
                    {{ $locale === 'bn' ? 'আপনার ফোন নম্বর ভেরিফাই করুন' : 'Verify your phone number' }}
                </h1>
                <p class="text-sm text-navy/80 leading-relaxed">
                    {{ $locale === 'bn'
                        ? 'ফ্রি বই পড়তে কোনো ভেরিফিকেশন লাগে না। তবে যেকোনো বই কেনা, সাবস্ক্রিপশন বা পেমেন্টের আগে আপনার বাংলাদেশি ফোন নম্বর SMS OTP দিয়ে ভেরিফাই করা বাধ্যতামূলক (OTP মেয়াদ ১ ঘণ্টা)।'
                        : 'Free books require no verification. Before purchasing books, subscriptions, or making payments, please verify your Bangladeshi phone number via SMS OTP (valid for 1 hour).' }}
                </p>
            </div>

            @if (! $otpGatewayEnabled)
                <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs sm:text-sm text-amber-900">
                    {{ $locale === 'bn'
                        ? 'SMS OTP গেটওয়ে সাময়িকভাবে বিরতিতে আছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন অথবা সাপোর্টে যোগাযোগ করুন।'
                        : 'SMS OTP delivery is temporarily paused. Please try again shortly or contact Support.' }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if (! session('phone_verify_number'))
                <form method="POST" action="{{ route('phone.verify.otp') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="verify_phone" class="block text-sm font-semibold text-navy mb-1">
                            {{ $locale === 'bn' ? 'বাংলাদেশি মোবাইল নম্বর' : 'Bangladeshi Mobile Number' }}
                        </label>
                        <input
                            id="verify_phone"
                            name="phone"
                            type="tel"
                            required
                            value="{{ old('phone', $pendingPhone) }}"
                            placeholder="017XXXXXXXX"
                            class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                        >
                        <p class="text-xs text-navy/65 mt-1">
                            {{ $locale === 'bn' ? 'ঘণ্টায় সর্বোচ্চ ৩ বার এবং দিনে সর্বোচ্চ ৫ বার OTP পাঠানো যায়।' : 'Limit: max 3 OTPs/hour and 5/day. 3-minute resend cooldown.' }}
                        </p>
                    </div>
                    <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                        {{ $locale === 'bn' ? 'SMS OTP পাঠান' : 'Send SMS OTP' }}
                    </button>
                </form>
            @else
                <div class="rounded-xl bg-paper-alt border border-border-warm px-4 py-3 flex items-center justify-between gap-2 text-sm">
                    <div>
                        <span class="text-navy/70">{{ $locale === 'bn' ? 'OTP পাঠানো হয়েছে:' : 'Code sent to:' }}</span>
                        <strong class="font-mono text-navy ml-1">{{ session('phone_verify_number') }}</strong>
                    </div>
                    <a href="{{ route('phone.verify.notice', ['change_phone' => 1]) }}" class="text-xs font-semibold text-brand hover:underline shrink-0">
                        {{ $locale === 'bn' ? 'নম্বর বদলান' : 'Change' }}
                    </a>
                </div>

                <form method="POST" action="{{ route('phone.verify.confirm') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="phone" value="{{ session('phone_verify_number') }}">
                    <div>
                        <label for="phone_otp_code" class="block text-sm font-semibold text-navy mb-1">
                            {{ $locale === 'bn' ? '৬ ডিজিটের SMS কোড' : '6-Digit SMS Code' }}
                        </label>
                        <input
                            id="phone_otp_code"
                            name="code"
                            type="text"
                            inputmode="numeric"
                            maxlength="6"
                            required
                            autofocus
                            placeholder="123456"
                            class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper font-mono text-lg tracking-widest text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                        >
                    </div>
                    <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold transition cursor-pointer">
                        {{ $locale === 'bn' ? 'ফোন ভেরিফাই করুন' : 'Verify Phone Number' }}
                    </button>
                </form>

                <form method="POST" action="{{ route('phone.verify.otp') }}" class="pt-1">
                    @csrf
                    <input type="hidden" name="phone" value="{{ session('phone_verify_number') }}">
                    <button
                        id="resend-phone-otp-btn"
                        type="submit"
                        data-cooldown="{{ $cooldownRemaining }}"
                        @disabled($cooldownRemaining > 0)
                        class="w-full min-h-11 px-4 rounded-xl border border-border-warm bg-paper-alt text-xs font-semibold text-navy disabled:opacity-50 cursor-pointer disabled:cursor-not-allowed"
                    >
                        @if ($cooldownRemaining > 0)
                            {{ $locale === 'bn' ? "পুনরায় OTP পাঠান ({$cooldownRemaining}s)" : "Resend OTP ({$cooldownRemaining}s)" }}
                        @else
                            {{ $locale === 'bn' ? 'পুনরায় OTP পাঠান' : 'Resend OTP' }}
                        @endif
                    </button>
                </form>
                <script>
                    (function () {
                        const btn = document.getElementById('resend-phone-otp-btn');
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
        </div>
    </div>
@endsection
