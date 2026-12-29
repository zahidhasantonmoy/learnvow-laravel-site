@php
    $isBn = app()->getLocale() === 'bn';
@endphp
@extends('layouts.app', ['title' => ($isBn ? 'প্রোফাইল ও প্রাইভেসি' : 'Account Profile & Privacy').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ $isBn ? 'প্রোফাইল ও প্রাইভেসি' : 'Profile & Privacy' }}</h1>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('library.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">{{ $isBn ? 'আমার লাইব্রেরি' : 'My Library' }}</a>
                <a href="{{ route('orders.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">{{ $isBn ? 'আমার অর্ডার' : 'My Orders' }}</a>
                <a href="{{ route('support.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">{{ $isBn ? 'সাপোর্ট' : 'Support' }}</a>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('account.profile.update') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $isBn ? 'প্রোফাইল ও পছন্দসমূহ সম্পাদনা' : 'Edit Profile & Preferences' }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="profile-name" class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'পূর্ণ নাম' : 'Full Name' }}</label>
                    <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="profile-locale" class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'ভাষা' : 'Language' }}</label>
                    <select id="profile-locale" name="locale" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                        <option value="en" @selected(old('locale', $user->locale) === 'en')>English</option>
                        <option value="bn" @selected(old('locale', $user->locale) === 'bn')>বাংলা</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'ইমেইল (পরিবর্তনযোগ্য নয়)' : 'Email (Read-only)' }}</label>
                    <input type="text" value="{{ $user->email ?: '—' }}" disabled class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper-alt text-sm text-navy/60">
                    @if (! empty($user->email))
                        <p class="text-xs mt-1">
                            @if ($user->email_verified_at)
                                <span class="text-emerald-700 font-semibold">{{ $isBn ? '✓ ইমেইল ভেরিফাইড' : '✓ Email Verified' }}</span>
                            @else
                                <a href="{{ route('verification.notice') }}" class="text-amber-700 font-semibold underline">{{ $isBn ? 'ইমেইল ভেরিফাই করুন →' : 'Verify Email →' }}</a>
                            @endif
                        </p>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'ফোন (পরিবর্তনযোগ্য নয়)' : 'Phone (Read-only)' }}</label>
                    <input type="text" value="{{ $user->phone ?: '—' }}" disabled class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper-alt text-sm text-navy/60">
                    <p class="text-xs mt-1">
                        @if ($user->phone_verified_at)
                            <span class="text-emerald-700 font-semibold">{{ $isBn ? '✓ ফোন ভেরিফাইড' : '✓ Phone Verified' }}</span>
                        @else
                            <a href="{{ route('phone.verify.notice') }}" class="text-amber-700 font-semibold underline">{{ $isBn ? 'ফোন ভেরিফাই করুন (কেনাকাটার জন্য আবশ্যক) →' : 'Verify Phone (Required for purchases) →' }}</a>
                        @endif
                    </p>
                </div>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                {{ $isBn ? 'প্রোফাইল সংরক্ষণ করুন' : 'Save Profile' }}
            </button>
        </form>

        @php
            $notifPrefs = array_merge([
                'email_orders' => true,
                'email_new_books' => true,
                'in_app_alerts' => true,
            ], is_array($user->notification_preferences ?? null) ? $user->notification_preferences : []);
        @endphp

        <form method="POST" action="{{ route('account.profile.notifications') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $isBn ? 'নোটিফিকেশন পছন্দসমূহ' : 'Notification Preferences' }}</h2>
            <div class="space-y-3 text-sm text-navy">
                <label class="flex items-center gap-3 min-h-11 cursor-pointer">
                    <input type="checkbox" name="email_orders" value="1" @checked($notifPrefs['email_orders']) class="w-4 h-4 accent-brand">
                    <span>{{ $isBn ? 'অর্ডার ও পেমেন্ট ইমেইল আপডেট' : 'Order & payment email updates' }}</span>
                </label>
                <label class="flex items-center gap-3 min-h-11 cursor-pointer">
                    <input type="checkbox" name="email_new_books" value="1" @checked($notifPrefs['email_new_books']) class="w-4 h-4 accent-brand">
                    <span>{{ $isBn ? 'অনুসরণকৃত লেখকের নতুন বইয়ের ইমেইল' : 'New book alerts from followed authors' }}</span>
                </label>
                <label class="flex items-center gap-3 min-h-11 cursor-pointer">
                    <input type="checkbox" name="in_app_alerts" value="1" @checked($notifPrefs['in_app_alerts']) class="w-4 h-4 accent-brand">
                    <span>{{ $isBn ? 'ইন-অ্যাপ নোটিফিকেশন বেল অ্যালার্ট' : 'In-app notification bell alerts' }}</span>
                </label>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                {{ $isBn ? 'পছন্দ সংরক্ষণ করুন' : 'Save Preferences' }}
            </button>
        </form>

        <form method="POST" action="{{ route('account.profile.password') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $isBn ? 'পাসওয়ার্ড পরিবর্তন করুন' : 'Change Password' }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="current-password" class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'বর্তমান পাসওয়ার্ড' : 'Current Password' }}</label>
                    <input id="current-password" type="password" name="current_password" required autocomplete="current-password" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="new-password" class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'নতুন পাসওয়ার্ড (ন্যূনতম ৮ অক্ষর)' : 'New Password (min 8 chars)' }}</label>
                    <input id="new-password" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="new-password-confirm" class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'নতুন পাসওয়ার্ড নিশ্চিত করুন' : 'Confirm New Password' }}</label>
                    <input id="new-password-confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                {{ $isBn ? 'পাসওয়ার্ড আপডেট করুন' : 'Update Password' }}
            </button>
        </form>

        <section class="rounded-2xl bg-red-50/60 border border-red-200 p-6 space-y-4">
            <div>
                <h2 class="font-serif text-xl font-bold text-red-900">{{ $isBn ? 'অ্যাকাউন্ট মুছে ফেলুন' : 'Delete Account' }}</h2>
                <p class="text-xs sm:text-sm text-red-800/90 mt-1">
                    @if ($isBn)
                        এটি স্থায়ীভাবে আপনার অ্যাকাউন্ট নিষ্ক্রিয় করবে, সব ডিভাইস/সেশন বাতিল করবে এবং ব্যক্তিগত তথ্য মুছে দেবে। নিশ্চিত করতে নিচে <strong>DELETE</strong> লিখুন।
                    @else
                        Permanently deactivates your account, revokes all active devices/sessions, and anonymizes your personal identifiers. Type <strong>DELETE</strong> below to confirm.
                    @endif
                </p>
            </div>
            <form method="POST" action="{{ route('account.profile.destroy') }}" class="flex flex-wrap items-center gap-3">
                @csrf
                @method('DELETE')
                <input type="text" name="confirm_delete" required placeholder="{{ $isBn ? 'DELETE লিখুন' : 'Type DELETE' }}" class="min-h-11 px-3.5 rounded-xl border border-red-300 bg-white text-sm font-mono">
                <button type="submit" class="min-h-11 px-5 rounded-xl bg-red-700 hover:bg-red-800 text-white text-sm font-semibold cursor-pointer">
                    {{ $isBn ? 'আমার অ্যাকাউন্ট স্থায়ীভাবে মুছুন' : 'Delete My Account' }}
                </button>
            </form>
        </section>
    </div>
@endsection
