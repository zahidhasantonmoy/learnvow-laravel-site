@extends('layouts.app', ['title' => __('author.nav.print_copies').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.print_copies') }} &amp; POD Status</h1>

        @include('author._nav')

        <section class="space-y-3">
            <h2 class="font-serif text-xl font-bold text-brand-deep">Print Opt-In by Book</h2>
            @if ($books->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">{{ __('author.dashboard.no_books') }}</div>
            @else
                <div class="rounded-2xl bg-surface border border-border-warm overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-paper-alt border-b border-border-warm text-xs uppercase text-brand-deep">
                            <tr>
                                <th class="px-4 py-3">Book</th>
                                <th class="px-4 py-3">Bangladesh POD</th>
                                <th class="px-4 py-3">Licensed Print PDF</th>
                                <th class="px-4 py-3 text-right">Manage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-warm">
                            @foreach ($books as $book)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-navy">{{ $book->title }}</td>
                                    <td class="px-4 py-3">{{ $book->bd_pod ? 'Enabled' : 'Disabled' }}</td>
                                    <td class="px-4 py-3">{{ $book->print_pdf ? 'Enabled' : 'Disabled' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('author.books.edit', $book) }}" class="text-xs font-semibold text-brand hover:underline">Edit Print Settings →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="space-y-3">
            <h2 class="font-serif text-xl font-bold text-brand-deep">Recent Print Orders for Your Books</h2>
            @if ($printOrders->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">No print-on-demand orders placed for your books yet.</div>
            @else
                <div class="rounded-2xl bg-surface border border-border-warm overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-paper-alt border-b border-border-warm text-xs uppercase text-brand-deep">
                            <tr>
                                <th class="px-4 py-3">Book</th>
                                <th class="px-4 py-3">Qty</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Ordered</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-warm">
                            @foreach ($printOrders as $po)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-navy">{{ $po->book?->title ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ $po->quantity }}</td>
                                    <td class="px-4 py-3 uppercase text-xs font-bold">{{ $po->status }}</td>
                                    <td class="px-4 py-3 text-xs text-navy/70">{{ $po->created_at?->format('Y-m-d') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
