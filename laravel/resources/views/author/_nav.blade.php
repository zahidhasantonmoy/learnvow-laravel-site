<div class="rounded-2xl bg-surface border border-border-warm p-3 sm:p-4 space-y-3 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-border-warm">
        <div class="inline-flex items-center gap-2">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold" style="background:var(--lv-secondary-soft,#EEF0FC);color:var(--lv-on-secondary-soft,#2A347A);">
                {{ __('author.studio_title') }}
            </span>
        </div>
        <a href="{{ url('/'.app()->getLocale().'/my-library') }}" class="min-h-10 px-3.5 inline-flex items-center rounded-full border border-border-warm bg-paper-alt text-xs font-semibold text-navy hover:border-brand hover:text-brand transition">
            ← {{ __('author.nav.back_to_reader') }}
        </a>
    </div>

    <nav aria-label="Author Studio" class="flex flex-wrap items-center gap-1.5 sm:gap-2">
        <a href="{{ route('author.dashboard') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.dashboard') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.dashboard') }}
        </a>
        <a href="{{ route('author.books.index') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.books.index') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.my_books') }}
        </a>
        <a href="{{ route('author.books.create') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.books.create', 'author.books.edit') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.publish_book') }}
        </a>
        <a href="{{ route('author.analytics') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.analytics') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.analytics') }}
        </a>
        <a href="{{ route('author.reviews') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.reviews') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.reviews') }}
        </a>
        <a href="{{ route('author.earnings') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.earnings') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.earnings') }}
        </a>
        <a href="{{ route('author.pool') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.pool') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.pool') }}
        </a>
        <a href="{{ route('author.payouts') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.payouts*') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.payouts') }}
        </a>
        <a href="{{ route('author.promotions') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.promotions*') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.promotions') }}
        </a>
        <a href="{{ route('author.audio') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.audio') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.audio') }}
        </a>
        <a href="{{ route('author.print_copies') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.print_copies') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.print_copies') }}
        </a>
        <a href="{{ route('author.settings') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.settings*') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.settings') }}
        </a>
        <a href="{{ route('author.tax_kyc') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold transition {{ request()->routeIs('author.tax_kyc') ? 'bg-brand text-white shadow-xs' : 'bg-paper text-navy border border-border-warm hover:bg-brand-soft hover:text-brand' }}">
            {{ __('author.nav.tax_kyc') }}
        </a>
    </nav>
</div>
