@props(['banners' => collect(), 'placement' => 'home_hero'])

@if ($banners->isNotEmpty())
    <div class="space-y-3" data-banner-placement="{{ $placement }}">
        @foreach ($banners as $banner)
            @php
                $locale = app()->getLocale();
                $title = $locale === 'bn'
                    ? ($banner->title_bn ?: $banner->title)
                    : ($banner->title ?: $banner->title_bn);
                $subtitle = $locale === 'bn'
                    ? ($banner->subtitle_bn ?: $banner->subtitle)
                    : ($banner->subtitle ?: $banner->subtitle_bn);
                $rawLink = trim((string) ($banner->link_url ?? ''));
                $safeLink = ($rawLink !== '' && (str_starts_with($rawLink, 'https://') || str_starts_with($rawLink, 'http://') || (str_starts_with($rawLink, '/') && ! str_starts_with($rawLink, '//'))))
                    ? $rawLink
                    : null;
                $rawImg = trim((string) ($banner->image_url ?? ''));
                $safeImg = ($rawImg !== '' && (str_starts_with($rawImg, 'https://') || str_starts_with($rawImg, 'http://') || (str_starts_with($rawImg, '/') && ! str_starts_with($rawImg, '//'))))
                    ? $rawImg
                    : null;
            @endphp

            <div class="rounded-2xl bg-surface border border-border-warm overflow-hidden shadow-xs">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 p-4 sm:p-5">
                    <div class="flex items-center gap-4 min-w-0">
                        @if ($safeImg)
                            <img
                                src="{{ $safeImg }}"
                                alt="{{ $title }}"
                                loading="lazy"
                                class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl object-cover border border-border-warm shrink-0"
                            >
                        @endif
                        <div class="min-w-0 space-y-1">
                            <p class="font-serif text-base sm:text-lg font-bold text-brand-deep truncate">{{ $title }}</p>
                            @if ($subtitle)
                                <p class="text-sm text-navy/80 line-clamp-2">{{ $subtitle }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($safeLink)
                        <a
                            href="{{ $safeLink }}"
                            class="min-h-11 px-5 inline-flex items-center justify-center rounded-full bg-brand hover:bg-brand-deep text-white text-sm font-semibold shrink-0 transition"
                        >
                            {{ $locale === 'bn' ? 'দেখুন →' : 'Explore →' }}
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
