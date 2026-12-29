@props(['book'])

@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $covers = $book->coverUrls();
    $bookUrl = url($localePrefix . '/books/' . $book->slug);
    $primaryTitle = $locale === 'bn' ? $book->title : ($book->title_en ?: $book->title);
    $rawSecondaryTitle = $locale === 'bn' ? $book->title_en : ($book->title !== $primaryTitle ? $book->title : null);
    $secondaryTitle = ($rawSecondaryTitle !== null && mb_strtolower(trim($rawSecondaryTitle)) !== mb_strtolower(trim($primaryTitle)))
        ? $rawSecondaryTitle
        : null;
    $authorName = $locale === 'bn'
        ? ($book->author?->pen_name ?? '')
        : ($book->author?->pen_name_en ?: ($book->author?->pen_name ?? ''));
    $activePromo = (! $book->is_free && ! $book->is_public_domain) ? $book->activePromotion() : null;
    $effectivePricePoisha = $book->effectivePricePoisha();
    $hasDiscountPromo = $activePromo !== null && $effectivePricePoisha < (int) $book->price_bdt;
    $priceLabel = \App\Support\BnNumeral::formatPrice($effectivePricePoisha);
    $originalPriceLabel = $hasDiscountPromo ? \App\Support\BnNumeral::formatPrice((int) $book->price_bdt) : null;
    $toneClasses = match ($book->id % 3) {
        0 => 'from-[#0B4759] to-[#0F5C73] text-white',
        1 => 'from-[#111827] to-[#1E466B] text-white',
        default => 'from-[#3E4BB3] to-[#0F5C73] text-white',
    };
@endphp

<article class="group bg-surface border border-border-warm rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition flex flex-col">
    <a href="{{ $bookUrl }}" class="block relative aspect-[2/3] bg-paper-alt overflow-hidden">
        @if ($covers['card'])
            <img
                src="{{ $covers['card'] }}"
                srcset="{{ $covers['thumb'] }} 180w, {{ $covers['card'] }} 360w, {{ $covers['detail'] }} 720w"
                sizes="(max-width: 640px) 46vw, (max-width: 1024px) 28vw, 220px"
                alt="{{ $book->title }} — {{ $authorName }}"
                width="240"
                height="360"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-300"
            >
        @else
            @php
                $coverCategoryLabel = $locale === 'bn'
                    ? ($book->category?->name ?? 'লার্নভাউ')
                    : ($book->category?->name_en ?? 'LearnVow');
                $hasTopLeftBadge = $book->is_public_domain || $book->is_free || $book->is_subscription_included;
            @endphp
            <div class="w-full h-full bg-gradient-to-br {{ $toneClasses }} p-4 flex flex-col justify-between" @if ($hasTopLeftBadge) style="padding-top: 2.5rem;" @endif>
                <div class="flex items-center justify-between gap-1 text-[10px] {{ $locale === 'bn' ? '' : 'uppercase tracking-wider' }} opacity-85">
                    <span class="truncate">{{ $coverCategoryLabel }}</span>
                    @if ($book->has_audiobook)
                        <span class="px-1.5 py-0.5 rounded bg-white/15 shrink-0">{{ $locale === 'bn' ? 'অডিও' : 'Audio' }}</span>
                    @endif
                </div>
                <div class="my-auto py-3">
                    <p class="font-serif font-bold text-base sm:text-lg leading-snug line-clamp-3">{{ $book->title }}</p>
                    @if ($book->title_en && $book->title_en !== $book->title)
                        <p class="text-xs opacity-80 mt-1 line-clamp-2">{{ $book->title_en }}</p>
                    @endif
                </div>
                <p class="text-xs opacity-90 border-t border-white/20 pt-2 truncate">{{ $authorName }}</p>
            </div>
        @endif

        <div class="absolute top-2.5 left-2.5 right-2.5 flex flex-wrap gap-1 pointer-events-none">
            @if ($book->is_public_domain)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-paper/95 text-brand-deep border border-border-warm shadow-xs">
                    {{ __('catalog.book.public_domain') }}
                </span>
            @elseif ($book->is_free)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-brand-soft/95 text-brand-deep shadow-xs">
                    {{ __('catalog.book.free') }}
                </span>
            @elseif ($book->is_subscription_included)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-brand-deep/95 text-paper shadow-xs">
                    {{ __('learnvow.sections.premium_badge') }}
                </span>
            @endif
            @if ($hasDiscountPromo)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-cta text-white shadow-xs">
                    {{ $locale === 'bn' ? 'প্রোমো' : 'Promo' }}
                </span>
            @endif
        </div>
    </a>

    <div class="p-3.5 flex-1 flex flex-col justify-between gap-2">
        <div class="relative">
            <h3 class="font-serif font-bold text-sm sm:text-base text-navy leading-snug line-clamp-2">
                <a href="{{ $bookUrl }}" title="{{ $primaryTitle }}" class="lv-tap-inline hover:text-brand transition">{{ $primaryTitle }}</a>
            </h3>
            @if ($secondaryTitle)
                <p class="text-xs text-navy/65 truncate mt-0.5">{{ $secondaryTitle }}</p>
            @endif
            @if ($book->author)
                <p class="text-xs text-navy/75 mt-1 leading-snug line-clamp-2 break-words">
                    <a href="{{ url($localePrefix . '/authors/' . $book->author->slug) }}" class="lv-tap hover:text-brand hover:underline">
                        {{ $authorName }}
                    </a>
                </p>
            @endif
        </div>

        <div class="pt-2 border-t border-border-warm/80 flex items-center justify-between gap-2">
            <div class="flex flex-wrap items-baseline gap-1.5 min-w-0">
                <span class="text-base font-bold {{ ($book->is_free || $effectivePricePoisha === 0) ? 'text-brand' : 'text-brand-deep' }}">
                    {{ $priceLabel }}
                </span>
                @if ($hasDiscountPromo && $originalPriceLabel)
                    <span class="text-xs text-navy/50 line-through">{{ $originalPriceLabel }}</span>
                    @if ($activePromo->discount_percent)
                        <span class="px-1.5 py-0.5 rounded bg-brand-soft text-brand-deep text-[10px] font-bold">
                            -{{ \App\Support\BnNumeral::convert((string) $activePromo->discount_percent) }}%
                        </span>
                    @endif
                @endif
            </div>

            @if ($book->rating_count > 0)
                <span class="text-xs font-semibold text-navy/80">
                    ★ {{ \App\Support\BnNumeral::convert(number_format((float) $book->rating_avg, 1)) }}
                    <span class="text-navy/55">({{ \App\Support\BnNumeral::convert($book->rating_count) }})</span>
                </span>
            @endif
        </div>
    </div>
</article>
