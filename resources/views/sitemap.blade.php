{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($urls as $url)
    <url>
        <loc>{{ $url['loc'] }}</loc>
@if (!empty($url['lastmod']))
        <lastmod>{{ $url['lastmod'] }}</lastmod>
@endif
@if (!empty($url['changefreq']))
        <changefreq>{{ $url['changefreq'] }}</changefreq>
@endif
@if (!empty($url['priority']))
        <priority>{{ $url['priority'] }}</priority>
@endif
@if (!empty($url['images']))
@foreach ($url['images'] as $image)
        <image:image>
            <image:loc>{{ $image['loc'] }}</image:loc>
@if (!empty($image['title']))
            <image:title><![CDATA[{{ $image['title'] }}]]></image:title>
@endif
@if (!empty($image['caption']))
            <image:caption><![CDATA[{{ $image['caption'] }}]]></image:caption>
@endif
        </image:image>
@endforeach
@endif
    </url>
@endforeach
</urlset>
