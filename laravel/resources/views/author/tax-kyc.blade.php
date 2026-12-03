@extends('layouts.app', ['title' => __('author.nav.tax_kyc').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    @php
        $rawNid = (string) ($author->nid_number ?? '');
        $maskedNid = strlen($rawNid) >= 4 ? '••••••'.substr($rawNid, -4) : ($rawNid !== '' ? 'Submitted' : 'Not provided');
        $rawBkash = (string) ($author->bkash_number ?? '');
        $maskedBkash = strlen($rawBkash) >= 6 ? substr($rawBkash, 0, 3).'•••••'.substr($rawBkash, -3) : 'Not set';
    @endphp

    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.tax_kyc') }}</h1>

        @include('author._nav')

        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-serif text-xl font-bold text-brand-deep">Identity &amp; Royalty Compliance</h2>
                <span class="px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-bold uppercase">{{ $author->status }}</span>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="rounded-xl bg-paper p-4 border border-border-warm">
                    <dt class="text-xs font-bold uppercase text-navy/60">Account Type</dt>
                    <dd class="font-semibold text-navy mt-1">{{ ucfirst($author->type ?: 'author') }}</dd>
                </div>
                <div class="rounded-xl bg-paper p-4 border border-border-warm">
                    <dt class="text-xs font-bold uppercase text-navy/60">Platform Royalty Share</dt>
                    <dd class="font-semibold text-brand-deep mt-1">{{ $author->revenue_share_pct }}% of net sales</dd>
                </div>
                <div class="rounded-xl bg-paper p-4 border border-border-warm">
                    <dt class="text-xs font-bold uppercase text-navy/60">NID / Government ID (Encrypted)</dt>
                    <dd class="font-mono font-semibold text-navy mt-1">{{ $maskedNid }}</dd>
                </div>
                <div class="rounded-xl bg-paper p-4 border border-border-warm">
                    <dt class="text-xs font-bold uppercase text-navy/60">bKash Payout Account (Encrypted)</dt>
                    <dd class="font-mono font-semibold text-navy mt-1">{{ $maskedBkash }}</dd>
                </div>
            </dl>

            <p class="text-xs text-navy/75">
                All NID, bank, and bKash payout fields are encrypted at rest. To update your bKash payout number, visit
                <a href="{{ route('author.settings') }}" class="text-brand font-semibold underline">Author Settings</a>.
            </p>
        </section>
    </div>
@endsection
