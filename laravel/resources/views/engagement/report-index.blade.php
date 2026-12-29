@extends('layouts.app', ['title' => __('engagement.report.index_title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-2">
                <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand-deep">
                    {{ __('engagement.report.sla_badge') }}
                </span>
                <h1 class="font-serif text-3xl font-bold text-navy">{{ __('engagement.report.index_title') }}</h1>
                <p class="text-sm text-navy/75">{{ __('engagement.report.index_subtitle') }}</p>
            </div>

            <a href="{{ route('reports.create') }}" class="inline-flex items-center min-h-12 px-5 rounded-full bg-brand hover:bg-brand-deep text-white text-sm font-semibold shadow-xs transition">
                {{ __('engagement.report.new_btn') }}
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-2xl border border-brand bg-brand-soft px-5 py-4 text-sm font-medium text-brand-deep">
                {{ session('status') }}
            </div>
        @endif

        @forelse ($reports as $report)
            @php
                // Status drives only presentation here; the stored value is the source of truth.
                $statusStyles = match ($report->status) {
                    'action_taken' => 'bg-brand-soft text-brand-deep border-brand/30',
                    'dismissed' => 'bg-surface-muted text-navy/70 border-border-warm',
                    'in_review' => 'bg-[#EEF0FC] text-[#2A347A] border-[#5B6AD0]/30',
                    default => 'bg-paper-alt text-navy border-border-warm',
                };
                $reportedTitle = match (true) {
                    $report->reportable instanceof \App\Models\Book => $report->reportable->title,
                    $report->reportable instanceof \App\Models\Review => __('support.reports.target_review', ['id' => \App\Support\BnNumeral::convert((string) $report->reportable->id)]),
                    default => __('engagement.report.removed_item'),
                };
            @endphp

            <article class="rounded-2xl bg-surface border border-border-warm p-5 sm:p-6 space-y-3 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-serif text-lg font-bold text-navy">
                        {{ __('engagement.report.ref', ['id' => \App\Support\BnNumeral::convert($report->id)]) }}
                    </h2>
                    <span class="inline-flex items-center min-h-7 px-3 rounded-full border text-xs font-semibold {{ $statusStyles }}">
                        {{ __('engagement.report.statuses.' . $report->status) }}
                    </span>
                </div>

                <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-navy/55">{{ __('engagement.report.book_label') }}</dt>
                        <dd class="text-navy">{{ $reportedTitle }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-navy/55">{{ __('engagement.report.reason_label') }}</dt>
                        <dd class="text-navy">{{ __('engagement.report.reasons.' . $report->reason) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-navy/55">{{ __('engagement.report.filed_on') }}</dt>
                        <dd class="text-navy">{{ \App\Support\BnNumeral::convert($report->created_at->format('d M Y')) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-navy/55">{{ __('engagement.report.sla_due') }}</dt>
                        <dd class="text-navy">{{ \App\Support\BnNumeral::convert($report->sla_due_at->format('d M Y')) }}</dd>
                    </div>
                </dl>

                <p class="text-sm text-navy/80 whitespace-pre-line border-t border-border-warm pt-3">{{ $report->details }}</p>

                @if ($report->resolution_notes)
                    <div class="rounded-xl bg-paper-alt border border-border-warm p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-navy/55 mb-1">{{ __('engagement.report.resolution') }}</p>
                        <p class="text-sm text-navy/85 whitespace-pre-line">{{ $report->resolution_notes }}</p>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl bg-surface border border-border-warm p-8 text-center space-y-3 shadow-xs">
                <p class="font-serif text-lg font-bold text-navy">{{ __('engagement.report.empty_title') }}</p>
                <p class="text-sm text-navy/75">{{ __('engagement.report.empty_body') }}</p>
                <a href="{{ route('reports.create') }}" class="inline-flex items-center min-h-12 px-5 rounded-full bg-brand hover:bg-brand-deep text-white text-sm font-semibold transition">
                    {{ __('engagement.report.new_btn') }}
                </a>
            </div>
        @endforelse

        @if ($reports->hasPages())
            <div>{{ $reports->links() }}</div>
        @endif
    </div>
@endsection
