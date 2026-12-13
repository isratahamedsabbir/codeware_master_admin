{{--
    The head meta of a page that does not exist (a 404, or any error page): the
    site-wide Global SEO — description, Open Graph, Twitter — for a URL with no
    Page row of its own. Always noindex/nofollow, and deliberately no canonical,
    og:url, hreflang or structured data: none of those may claim an address for a
    page that isn't there (which is why partials._seo-meta is not used here).
--}}
@php($seo = \App\Support\Seo\SeoResolver::resolve(request(), null, null))
<meta name="robots" content="noindex, nofollow">
@if ($seo->description)
    <meta name="description" content="{{ $seo->description }}">
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $seo->siteName }}">
<meta property="og:locale" content="{{ str_replace('-', '_', $seo->locale) }}">
@if ($seo->ogTitle)
    <meta property="og:title" content="{{ $seo->ogTitle }}">
@endif
@if ($seo->ogDescription)
    <meta property="og:description" content="{{ $seo->ogDescription }}">
@endif
@if ($seo->ogImage)
    <meta property="og:image" content="{{ $seo->ogImage }}">
    <meta property="og:image:alt" content="{{ $seo->ogImageAlt }}">
@endif
<meta name="twitter:card" content="{{ $seo->twitterCard }}">
@if ($seo->twitterSite)
    <meta name="twitter:site" content="{{ $seo->twitterSite }}">
@endif
@if ($seo->twitterTitle)
    <meta name="twitter:title" content="{{ $seo->twitterTitle }}">
@endif
@if ($seo->twitterDescription)
    <meta name="twitter:description" content="{{ $seo->twitterDescription }}">
@endif
@if ($seo->twitterImage)
    <meta name="twitter:image" content="{{ $seo->twitterImage }}">
@endif
