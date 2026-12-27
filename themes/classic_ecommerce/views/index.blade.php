<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
</head>
<body class="bg-page-bg font-storefront text-sf-text antialiased">
@include('partials._custom-code-body-open')

@php
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    // Hero slider (Theme Settings → Banners): each slide {image, title,
    // description, url}; older image-only data still renders.
    $heroSlides = \App\Support\HeroSlides::forStorefront();
    $editing = \App\Support\SiteEditor::active(request());
    // Each rendered slide's position in the saved list (blank-image slides are skipped on the
    // page but still occupy a slot), so the editor writes to the right one.
    $heroIdx = array_keys(array_filter(\App\Support\HeroSlides::stored(), fn ($slide) => $slide['image'] !== ''));
    $heroKey = \App\Support\SiteEditor::HERO_KEY;
    $promoImage1 = \App\Models\Setting::get('home_promo_banner_1');
    $promoImage2 = \App\Models\Setting::get('home_promo_banner_2');

    // Promo tile links (Theme Settings): a site path or an http(s) URL ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â
    // anything else (blank, javascript:, …) falls back to the Shop page. Read
    // from the ecommerce theme's own theme.json.
    $promoLink = fn (string $key): string => \App\Support\HeroSlides::safeUrl(\App\Support\ThemeSettings::text('classic_ecommerce', $key));

    // Products off (Settings → Features): the home page carries no product
    // sections, so skip the queries too and hand the partials empty lists.
    $productsEnabled = \App\Support\Features::enabled('products');

    $featured = ! $productsEnabled ? collect() : \App\Models\Product::active()
        ->featured()
        ->with(['categories.page', 'brand', 'tags', 'page', 'flashDeals'])
        ->withSoldQuantity()
        ->orderBy('sort_order')
        ->limit(10)
        ->get();

    // Top categories: the picture-card row near the top. Its own flag (Admin → Categories →
    // "Top category"), separate from Featured, which drives the product rows further down.
    $topCategories = ! $productsEnabled ? collect() : \App\Models\ProductCategory::active()
        ->where('top_category', true)
        ->with('page')
        ->orderBy('sort_order')
        ->get()
        ->filter(fn ($category) => $category->page !== null);

    // Featured categories: every one of them gets a product row after the advertisement.
    $homeCategories = ! $productsEnabled ? collect() : \App\Models\ProductCategory::active()
        ->where('featured', true)
        ->with([
            'page',
            'parent',
            'products' => fn ($q) => $q->active()
                ->with(['categories.page', 'brand', 'tags', 'page', 'flashDeals'])
                ->withSoldQuantity()
                ->orderBy('sort_order')
                ->limit(8),
        ])
        ->withCount(['products' => fn ($q) => $q->active()])
        ->orderBy('sort_order')
        ->get()
        ->filter(fn ($category) => $category->page !== null);

    // Digital products (PDF / Word / video downloads): a row of their own below the category rows.
    $digitalProducts = ! $productsEnabled ? collect() : \App\Models\Product::active()
        ->digital()
        ->with(['categories.page', 'brand', 'tags', 'page', 'flashDeals'])
        ->withSoldQuantity()
        ->orderBy('sort_order')
        ->latest()
        ->limit(8)
        ->get();

    $homeBrands = ! $productsEnabled ? collect() : \App\Models\ProductBrand::active()
        ->orderBy('sort_order')
        ->take(10)
        ->get();

    $newArrivals = ! $productsEnabled ? collect() : \App\Models\Product::active()
        ->with(['categories.page', 'brand', 'tags', 'page', 'flashDeals'])
        ->withSoldQuantity()
        ->latest()
        ->limit(8)
        ->get();

    // Ranked by total units sold on non-cancelled orders.
    $bestSellers = ! $productsEnabled ? collect() : \App\Models\Product::active()
        ->with(['categories.page', 'brand', 'tags', 'page', 'flashDeals'])
        ->withSoldQuantity()
        ->whereHas('orderItems', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled')))
        ->orderByDesc('sold_quantity')
        ->limit(8)
        ->get();
@endphp

@include('theme-classic_ecommerce::partials._header')

<main>
    @include('theme-classic_ecommerce::partials._home-hero')

    @if ($productsEnabled)
        @include('theme-classic_ecommerce::partials._home-top-categories')

        @include('theme-classic_ecommerce::partials._home-product-sections')

        @include('theme-classic_ecommerce::partials._home-category-sections')

        @include('theme-classic_ecommerce::partials._home-digital-products')
    @endif

    @include('theme-classic_ecommerce::partials._home-cms-sections')
</main>

@include('theme-classic_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
