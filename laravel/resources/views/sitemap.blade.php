{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
    @foreach (['en', 'bn'] as $loc)
        <url>
            <loc>{{ url('/' . $loc) }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en') }}" />
            <changefreq>daily</changefreq>
            <priority>1.0</priority>
        </url>
        <url>
            <loc>{{ url('/' . $loc . '/books') }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/books') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/books') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/books') }}" />
            <changefreq>daily</changefreq>
            <priority>0.9</priority>
        </url>
        <url>
            <loc>{{ url('/' . $loc . '/help') }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/help') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/help') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/help') }}" />
            <changefreq>monthly</changefreq>
            <priority>0.6</priority>
        </url>
        <url>
            <loc>{{ url('/' . $loc . '/about') }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/about') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/about') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/about') }}" />
            <changefreq>monthly</changefreq>
            <priority>0.6</priority>
        </url>
        <url>
            <loc>{{ url('/' . $loc . '/contact') }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/contact') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/contact') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/contact') }}" />
            <changefreq>monthly</changefreq>
            <priority>0.6</priority>
        </url>
        <url>
            <loc>{{ url('/' . $loc . '/royalty-policy') }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/royalty-policy') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/royalty-policy') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/royalty-policy') }}" />
            <changefreq>monthly</changefreq>
            <priority>0.6</priority>
        </url>
        <url>
            <loc>{{ url('/' . $loc . '/publishing-guide') }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/publishing-guide') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/publishing-guide') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/publishing-guide') }}" />
            <changefreq>monthly</changefreq>
            <priority>0.6</priority>
        </url>
        <url>
            <loc>{{ url('/' . $loc . '/blog') }}</loc>
            <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/blog') }}" />
            <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/blog') }}" />
            <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/blog') }}" />
            <changefreq>weekly</changefreq>
            <priority>0.7</priority>
        </url>
        @foreach (['how-learnvow-80-percent-royalty-works', 'bengali-ebook-reader-offline-guide'] as $blogSlug)
            <url>
                <loc>{{ url('/' . $loc . '/blog/' . $blogSlug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/blog/' . $blogSlug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/blog/' . $blogSlug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/blog/' . $blogSlug) }}" />
                <changefreq>monthly</changefreq>
                <priority>0.6</priority>
            </url>
        @endforeach
        @foreach (['privacy', 'terms', 'refund', 'copyright'] as $legalSlug)
            <url>
                <loc>{{ url('/' . $loc . '/legal/' . $legalSlug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/legal/' . $legalSlug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/legal/' . $legalSlug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/legal/' . $legalSlug) }}" />
                <changefreq>monthly</changefreq>
                <priority>0.4</priority>
            </url>
        @endforeach
    @endforeach

    @foreach ($categories as $category)
        @foreach (['en', 'bn'] as $loc)
            <url>
                <loc>{{ url('/' . $loc . '/categories/' . $category->slug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/categories/' . $category->slug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/categories/' . $category->slug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/categories/' . $category->slug) }}" />
                <lastmod>{{ $category->updated_at?->toAtomString() }}</lastmod>
                <changefreq>weekly</changefreq>
                <priority>0.8</priority>
            </url>
        @endforeach
    @endforeach

    @foreach ($books as $book)
        @foreach (['en', 'bn'] as $loc)
            <url>
                <loc>{{ url('/' . $loc . '/books/' . $book->slug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/books/' . $book->slug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/books/' . $book->slug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/books/' . $book->slug) }}" />
                <lastmod>{{ $book->updated_at?->toAtomString() }}</lastmod>
                <changefreq>weekly</changefreq>
                <priority>0.9</priority>
            </url>
        @endforeach
    @endforeach

    @foreach ($authors as $author)
        @foreach (['en', 'bn'] as $loc)
            <url>
                <loc>{{ url('/' . $loc . '/authors/' . $author->slug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/authors/' . $author->slug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/authors/' . $author->slug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/authors/' . $author->slug) }}" />
                <lastmod>{{ $author->updated_at?->toAtomString() }}</lastmod>
                <changefreq>weekly</changefreq>
                <priority>0.7</priority>
            </url>
        @endforeach
    @endforeach

    @foreach ($series ?? [] as $seriesSlug)
        @foreach (['en', 'bn'] as $loc)
            <url>
                <loc>{{ url('/' . $loc . '/series/' . $seriesSlug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/series/' . $seriesSlug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/series/' . $seriesSlug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/series/' . $seriesSlug) }}" />
                <changefreq>weekly</changefreq>
                <priority>0.7</priority>
            </url>
        @endforeach
    @endforeach

    @foreach ($clubs ?? [] as $club)
        @foreach (['en', 'bn'] as $loc)
            <url>
                <loc>{{ url('/' . $loc . '/clubs/' . $club->slug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/clubs/' . $club->slug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/clubs/' . $club->slug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/clubs/' . $club->slug) }}" />
                <lastmod>{{ $club->updated_at?->toAtomString() }}</lastmod>
                <changefreq>weekly</changefreq>
                <priority>0.6</priority>
            </url>
        @endforeach
    @endforeach

    @foreach ($pages ?? [] as $page)
        @foreach (['en', 'bn'] as $loc)
            <url>
                <loc>{{ url('/' . $loc . '/p/' . $page->slug) }}</loc>
                <xhtml:link rel="alternate" hreflang="en" href="{{ url('/en/p/' . $page->slug) }}" />
                <xhtml:link rel="alternate" hreflang="bn" href="{{ url('/bn/p/' . $page->slug) }}" />
                <xhtml:link rel="alternate" hreflang="x-default" href="{{ url('/en/p/' . $page->slug) }}" />
                <lastmod>{{ $page->updated_at?->toAtomString() }}</lastmod>
                <changefreq>monthly</changefreq>
                <priority>0.5</priority>
            </url>
        @endforeach
    @endforeach
</urlset>
