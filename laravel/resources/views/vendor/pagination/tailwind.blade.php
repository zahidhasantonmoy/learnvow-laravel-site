@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('pagination.nav_label') }}">
        <div class="flex gap-2 items-center justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="min-h-11 inline-flex items-center px-4 py-2 text-sm font-medium text-navy/50 bg-surface border border-border-warm cursor-not-allowed rounded-xl">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="min-h-11 inline-flex items-center px-4 py-2 text-sm font-semibold text-brand-deep bg-surface border border-border-warm rounded-xl hover:bg-brand-soft transition">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="min-h-11 inline-flex items-center px-4 py-2 text-sm font-semibold text-brand-deep bg-surface border border-border-warm rounded-xl hover:bg-brand-soft transition">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="min-h-11 inline-flex items-center px-4 py-2 text-sm font-medium text-navy/50 bg-surface border border-border-warm cursor-not-allowed rounded-xl">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        <div class="hidden sm:flex-1 sm:flex sm:gap-3 sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-navy/75">
                    {{ __('pagination.showing') }}
                    @if ($paginator->firstItem())
                        <span class="font-semibold text-navy">{{ \App\Support\BnNumeral::convert((string) $paginator->firstItem()) }}</span>
                        {{ __('pagination.to') }}
                        <span class="font-semibold text-navy">{{ \App\Support\BnNumeral::convert((string) $paginator->lastItem()) }}</span>
                    @else
                        <span class="font-semibold text-navy">{{ \App\Support\BnNumeral::convert((string) $paginator->count()) }}</span>
                    @endif
                    {{ __('pagination.of') }}
                    <span class="font-semibold text-navy">{{ \App\Support\BnNumeral::convert((string) $paginator->total()) }}</span>
                    {{ __('pagination.results') }}
                </p>
            </div>

            <div>
                <span class="inline-flex shadow-xs rounded-xl overflow-hidden border border-border-warm">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ strip_tags(__('pagination.previous')) }}" class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 text-sm text-navy/40 bg-surface cursor-not-allowed">
                            &lsaquo;
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ strip_tags(__('pagination.previous')) }}" class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 text-sm font-semibold text-brand-deep bg-surface hover:bg-brand-soft transition">
                            &lsaquo;
                        </a>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true" class="min-h-11 inline-flex items-center px-3 text-sm text-navy/60 bg-surface border-l border-border-warm">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @php
                                    $pageLabel = \App\Support\BnNumeral::convert((string) $page);
                                @endphp
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 text-sm font-bold text-white bg-brand border-l border-border-warm">
                                        {{ $pageLabel }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" aria-label="{{ __('pagination.go_to_page', ['page' => $pageLabel]) }}" class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 text-sm font-semibold text-navy bg-surface border-l border-border-warm hover:bg-brand-soft hover:text-brand-deep transition">
                                        {{ $pageLabel }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ strip_tags(__('pagination.next')) }}" class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 text-sm font-semibold text-brand-deep bg-surface border-l border-border-warm hover:bg-brand-soft transition">
                            &rsaquo;
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="{{ strip_tags(__('pagination.next')) }}" class="min-h-11 min-w-11 inline-flex items-center justify-center px-3 text-sm text-navy/40 bg-surface border-l border-border-warm cursor-not-allowed">
                            &rsaquo;
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
