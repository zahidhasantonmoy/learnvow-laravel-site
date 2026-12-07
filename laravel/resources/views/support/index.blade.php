@php
    $isBn = app()->getLocale() === 'bn';
@endphp
@extends('layouts.app', ['title' => ($isBn ? 'সাপোর্ট টিকেট' : 'Support Tickets').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ $isBn ? 'হেল্প ও সাপোর্ট টিকেট' : 'Help & Support Tickets' }}</h1>
                <p class="text-sm text-navy/75 mt-1">{{ $isBn ? 'অর্ডার, TrxID, রিফান্ড বা অ্যাকাউন্ট সংক্রান্ত সাহায্যের জন্য টিকেট খুলুন।' : 'Need help with an order, TrxID, refund, or account issue? Open a ticket and our Support team will respond.' }}</p>
            </div>
            <a href="{{ url('/'.app()->getLocale().'/help') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">
                {{ $isBn ? 'FAQ দেখুন →' : 'View FAQ →' }}
            </a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('support.store') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $isBn ? 'নতুন সাপোর্ট টিকেট খুলুন' : 'Open a New Support Ticket' }}</h2>
            <div>
                <label for="support-subject" class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'বিষয়' : 'Subject' }} <span class="text-red-600">*</span></label>
                <input id="support-subject" type="text" name="subject" required maxlength="190" value="{{ old('subject') }}" placeholder="{{ $isBn ? 'যেমন: পেমেন্ট TrxID বা বই ডাউনলোড সমস্যা' : 'e.g. Payment TrxID question or book download issue' }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
            </div>
            <div>
                <label for="support-message" class="block text-xs font-bold text-navy mb-1">{{ $isBn ? 'বার্তা' : 'Message' }} <span class="text-red-600">*</span></label>
                <textarea id="support-message" name="message" rows="4" required maxlength="3000" placeholder="{{ $isBn ? 'প্রয়োজনে আপনার অর্ডার নম্বর বা TrxID লিখুন...' : 'Include your Order # or TrxID if applicable...' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-border-warm bg-paper text-sm">{{ old('message') }}</textarea>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold cursor-pointer">
                {{ $isBn ? 'সাপোর্ট টিকেট জমা দিন' : 'Submit Support Ticket' }}
            </button>
        </form>

        <section class="space-y-4">
            <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ $isBn ? 'আমার সাপোর্ট টিকেটসমূহ' : 'My Support Tickets' }}</h2>
            @if ($tickets->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                    {{ $isBn ? 'আপনি এখনো কোনো সাপোর্ট টিকেট খোলেননি।' : 'You have not opened any support tickets yet.' }}
                </div>
            @else
                @foreach ($tickets as $ticket)
                    <article class="rounded-2xl bg-surface border border-border-warm p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-mono text-xs font-bold text-brand">{{ $ticket->ticket_number }}</p>
                                <h3 class="font-serif text-lg font-bold text-navy">{{ $ticket->subject }}</h3>
                            </div>
                            @php
                                $statusLabel = $isBn ? match ($ticket->status) {
                                    'open' => 'খোলা',
                                    'replied' => 'উত্তর দেওয়া হয়েছে',
                                    'escalated' => 'এসকালেটেড',
                                    'resolved' => 'সমাধান হয়েছে',
                                    'closed' => 'বন্ধ',
                                    default => $ticket->status,
                                } : $ticket->status;
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-paper-alt border border-border-warm text-navy">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="space-y-2">
                            @foreach ($ticket->messages as $msg)
                                @php
                                    $roleLabel = $isBn ? match ($msg->sender_role) {
                                        'reader' => 'পাঠক',
                                        'support' => 'সাপোর্ট',
                                        'admin' => 'অ্যাডমিন',
                                        default => $msg->sender_role,
                                    } : $msg->sender_role;
                                @endphp
                                <div class="rounded-xl p-3 text-sm {{ $msg->sender_role === 'reader' ? 'bg-paper border border-border-warm' : 'bg-brand-soft/60 border border-brand/25' }}">
                                    <p class="text-xs font-bold uppercase text-navy/70">{{ $roleLabel }} · {{ $msg->created_at?->diffForHumans() }}</p>
                                    <p class="mt-1 text-navy">{{ $msg->body }}</p>
                                </div>
                            @endforeach
                        </div>

                        @if ($ticket->status !== 'closed')
                            <form method="POST" action="{{ route('support.reply', $ticket) }}" class="flex flex-wrap gap-2">
                                @csrf
                                <input type="text" name="body" required maxlength="3000" placeholder="{{ $isBn ? 'পরবর্তী বার্তা লিখুন...' : 'Add a follow-up message...' }}" class="flex-1 min-w-52 min-h-11 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                                <button type="submit" class="min-h-11 px-4 rounded-xl bg-brand text-white text-xs font-semibold cursor-pointer">{{ $isBn ? 'উত্তর দিন' : 'Reply' }}</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            @endif
        </section>
    </div>
@endsection
