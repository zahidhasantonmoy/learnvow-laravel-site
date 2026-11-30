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
</urlset>
