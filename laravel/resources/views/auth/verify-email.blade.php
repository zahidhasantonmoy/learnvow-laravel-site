@php
    $locale = app()->getLocale();
@endphp

@extends('layouts.app', [
    'title' => ($locale === 'bn' ? 'ইমেইল ভেরিফাই করুন' : 'Verify Your Email') . ' | ' . __('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-lg mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 shadow-sm space-y-6">
            <div class="space-y-2">
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900">
                    {{ $locale === 'bn' ? 'ইমেইল ভেরিফিকেশন আবশ্যক' : 'Email Verification Required' }}
                </span>
                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-brand-deep">
                    {{ $locale === 'bn' ? 'আপনার ইমেইল ভেরিফাই করুন' : 'Verify your email address' }}
                </h1>
                <p class="text-sm text-navy/80 leading-relaxed">
                    @if ($locale === 'bn')
                        আমরা <strong>{{ $user->email }}</strong> ঠিকানায় একটি ৬ ডিজিটের ভেরিফিকেশন কোড ও লিংক পাঠিয়েছি। বই কেনা বা সাবস্ক্রিপশন নেওয়ার আগে ইমেইল ভেরিফাই করুন।
                    @else
                        We sent a 6-digit verification code and a 1-click verification link to <strong>{{ $user->email }}</strong>. Please verify your email before purchasing books or subscriptions.
                    @endif
                </p>
            </div>

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('verification.code') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="verification_code" class="block text-sm font-semibold text-navy mb-1">
                        {{ $locale === 'bn' ? '৬ ডিজিটের ভেরিফিকেশন কোড' : '6-Digit Verification Code' }}
                    </label>
                    <input
                        id="verification_code"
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
                    {{ $locale === 'bn' ? 'ইমেইল ভেরিফাই করুন' : 'Verify Email' }}
                </button>
            </form>

            <div class="pt-4 border-t border-border-warm flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs text-navy/70">
                    {{ $locale === 'bn' ? 'ইমেইল পাননি? স্প্যাম ফোল্ডার দেখুন অথবা আবার পাঠান।' : 'Didn’t receive the email? Check spam or resend.' }}
                </span>
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="min-h-11 px-4 rounded-xl border border-border-warm bg-paper-alt hover:bg-surface-muted text-xs font-semibold text-brand-deep cursor-pointer">
                        {{ $locale === 'bn' ? 'আবার কোড পাঠান' : 'Resend Email' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
