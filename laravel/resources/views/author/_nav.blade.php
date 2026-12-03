<nav aria-label="Author Studio" class="flex flex-wrap items-center gap-2 border-b border-border-warm pb-4">
    <a href="{{ route('author.dashboard') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.dashboard') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.dashboard') }}
    </a>
    <a href="{{ route('author.books.index') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.books.index') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.my_books') }}
    </a>
    <a href="{{ route('author.books.create') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.books.create', 'author.books.edit') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.publish_book') }}
    </a>
    <a href="{{ route('author.analytics') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.analytics') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.analytics') }}
    </a>
    <a href="{{ route('author.reviews') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.reviews') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.reviews') }}
    </a>
    <a href="{{ route('author.earnings') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.earnings') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.earnings') }}
    </a>
    <a href="{{ route('author.pool') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.pool') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.pool') }}
    </a>
    <a href="{{ route('author.payouts') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.payouts*') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.payouts') }}
    </a>
    <a href="{{ route('author.promotions') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.promotions*') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.promotions') }}
    </a>
    <a href="{{ route('author.audio') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.audio') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.audio') }}
    </a>
    <a href="{{ route('author.print_copies') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.print_copies') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.print_copies') }}
    </a>
    <a href="{{ route('author.settings') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.settings*') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.settings') }}
    </a>
    <a href="{{ route('author.tax_kyc') }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl text-sm font-semibold {{ request()->routeIs('author.tax_kyc') ? 'bg-brand-deep text-paper' : 'bg-surface border border-border-warm text-navy hover:bg-surface-muted' }}">
        {{ __('author.nav.tax_kyc') }}
    </a>
</nav>
