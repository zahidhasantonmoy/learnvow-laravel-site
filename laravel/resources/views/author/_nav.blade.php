<nav aria-label="Author Studio" class="flex flex-wrap items-center gap-2 border-b border-border-warm pb-4">
    <a href="{{ route('author.dashboard') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.dashboard') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.dashboard') }}
    </a>
    <a href="{{ route('author.books.create') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.books.*') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.publish_book') }}
    </a>
    <a href="{{ route('author.earnings') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.earnings') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.earnings') }}
    </a>
    <a href="{{ route('author.payouts') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.payouts*') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.payouts') }}
    </a>
    <a href="{{ route('author.promotions') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.promotions*') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.promotions') }}
    </a>
</nav>
