{{-- Every language version is its own <url>, each listing all versions as xhtml:link alternates (Google's hreflang sitemap format). --}}
{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset
    xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
    xmlns:xhtml="http://www.w3.org/1999/xhtml"
    xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
>
@foreach ($sitemapEntries as $sitemapEntry)
@foreach ($sitemapEntry['urlsByLocale'] as $url)
    <url>
        <loc>{{ $url }}</loc>
@if ($sitemapEntry['lastModified'])
        <lastmod>{{ $sitemapEntry['lastModified']->toAtomString() }}</lastmod>
@endif
@foreach ($sitemapEntry['urlsByLocale'] as $alternateLocale => $alternateUrl)
        <xhtml:link rel="alternate" hreflang="{{ $alternateLocale }}" href="{{ $alternateUrl }}" />
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $sitemapEntry['urlsByLocale'][config('app.fallback_locale')] }}" />
@foreach ($sitemapEntry['imageUrls'] as $imageUrl)
        <image:image>
            <image:loc>{{ $imageUrl }}</image:loc>
        </image:image>
@endforeach
    </url>
@endforeach
@endforeach
</urlset>
