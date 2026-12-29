@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $pageTitle = ($locale === 'bn' ? 'যোগাযোগ করুন' : 'Contact Us') . ' | ' . __('learnvow.brand');
    $metaDesc = $locale === 'bn'
        ? 'LearnVow সাপোর্ট, লেখক সহায়তা ও কপিরাইট সংক্রান্ত যেকোনো প্রশ্নের জন্য আমাদের সাথে যোগাযোগ করুন।'
        : 'Contact LearnVow support for reader help, author inquiries, partnerships, or copyright takedown notices.';
    $canonical = url($localePrefix . '/contact');
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="space-y-2">
            <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand-deep">
                {{ $locale === 'bn' ? 'সহায়তা ও যোগাযোগ' : 'Support & Inquiries' }}
            </span>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">
                {{ $locale === 'bn' ? 'যোগাযোগ করুন' : 'Contact Us' }}
            </h1>
            <p class="text-sm sm:text-base text-navy/80 max-w-2xl">
                {{ $metaDesc }}
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 shadow-xs space-y-5">
                @if ($errors->any())
                    <div role="alert" class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.submit') }}" class="space-y-4">
                    @csrf
                    {{-- Anti-spam honeypot field --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="contact-website">Website</label>
                        <input id="contact-website" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="contact-name" class="block text-sm font-semibold text-navy mb-1">
                                {{ $locale === 'bn' ? 'আপনার নাম' : 'Your Name' }}
                            </label>
                            <input id="contact-name" type="text" name="name" required maxlength="120" value="{{ old('name', auth()->user()?->name) }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                        </div>
                        <div>
                            <label for="contact-email" class="block text-sm font-semibold text-navy mb-1">
                                {{ $locale === 'bn' ? 'ইমেইল ঠিকানা' : 'Email Address' }}
                            </label>
                            <input id="contact-email" type="email" name="email" required maxlength="191" value="{{ old('email', auth()->user()?->email) }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                        </div>
                    </div>

                    <div>
                        <label for="contact-subject" class="block text-sm font-semibold text-navy mb-1">
                            {{ $locale === 'bn' ? 'বিষয়' : 'Subject' }}
                        </label>
                        <input id="contact-subject" type="text" name="subject" required maxlength="160" value="{{ old('subject') }}" placeholder="{{ $locale === 'bn' ? 'যেমন: পেমেন্ট যাচাই, বইয়ের ত্রুটি বা পরামর্শ' : 'e.g. Payment question, book issue, or feedback' }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy focus:outline-none focus:ring-2 focus:ring-brand">
                    </div>

                    <div>
                        <label for="contact-message" class="block text-sm font-semibold text-navy mb-1">
                            {{ $locale === 'bn' ? 'আপনার বার্তা' : 'Message' }}
                        </label>
                        <textarea id="contact-message" name="message" rows="5" required minlength="10" maxlength="3000" placeholder="{{ $locale === 'bn' ? 'আপনার প্রশ্ন বা সমস্যার বিস্তারিত লিখুন…' : 'Describe your question or feedback…' }}" class="w-full p-4 rounded-xl border border-border-warm bg-paper text-sm text-navy focus:outline-none focus:ring-2 focus:ring-brand">{{ old('message') }}</textarea>
                    </div>

                    <button type="submit" class="w-full sm:w-auto min-h-12 px-7 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                        {{ $locale === 'bn' ? 'বার্তা পাঠান' : 'Send Message' }}
                    </button>
                </form>
            </div>

            <aside class="lg:col-span-5 space-y-4">
                <div class="rounded-2xl bg-surface border border-border-warm p-6 space-y-3">
                    <h2 class="font-serif text-lg font-bold text-brand-deep">
                        {{ $locale === 'bn' ? 'সরাসরি যোগাযোগ' : 'Direct Contact' }}
                    </h2>
                    <p class="text-sm text-navy/80">
                        {{ $locale === 'bn' ? 'সাধারণ সহায়তা:' : 'General Support:' }}
                        <a href="mailto:support@vynixcore.top" class="font-semibold text-brand hover:underline">support@vynixcore.top</a>
                    </p>
                    <p class="text-sm text-navy/80">
                        {{ $locale === 'bn' ? 'কপিরাইট ও টেকডাউন (৪৮ ঘণ্টা SLA):' : 'Copyright & Takedown (48h SLA):' }}
                        <a href="mailto:copyright@vynixcore.top" class="font-semibold text-brand hover:underline">copyright@vynixcore.top</a>
                    </p>
                </div>

                <div class="rounded-2xl bg-paper-alt border border-border-warm p-6 space-y-3">
                    <h2 class="font-serif text-lg font-bold text-brand-deep">
                        {{ $locale === 'bn' ? 'দ্রুত লিংক' : 'Quick Links' }}
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ url($localePrefix . '/help') }}" class="text-brand font-semibold hover:underline">{{ __('launch.legal.help_faq_title') }} →</a></li>
                        <li><a href="{{ url($localePrefix . '/legal/refund') }}" class="text-brand font-semibold hover:underline">{{ __('launch.legal.refund_title') }} →</a></li>
                        <li><a href="{{ url($localePrefix . '/legal/copyright') }}" class="text-brand font-semibold hover:underline">{{ __('launch.legal.copyright_title') }} →</a></li>
                        <li><a href="{{ url($localePrefix . '/about') }}" class="text-brand font-semibold hover:underline">{{ $locale === 'bn' ? 'আমাদের সম্পর্কে' : 'About LearnVow' }} →</a></li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
@endsection
