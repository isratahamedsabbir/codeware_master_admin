<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
    @include('theme-modern_ecommerce::partials._theme-tokens')
</head>
<body class="bg-white text-gray-900 antialiased">
@include('partials._custom-code-body-open')

@php
    // Hero slides: the rows from Page Settings → Home (this theme's theme.json), or
    // the sample slides below until there is one.
    $editing = \App\Support\SiteEditor::active(request());
    $heroKey = 'theme_modern_ecommerce_hero_slides';
    $promoKey = 'theme_modern_ecommerce_promos';
    // The editor needs each row's real position in the saved list, so blank rows are
    // filtered out here (keeping their keys) instead of inside theme_rows().
    $heroSlides = collect(theme_rows('hero_slides'))
        ->map(fn (array $row) => \App\Support\SiteEditor::localizeRow($row))
        ->filter(fn (array $row) => filled($row['title'] ?? null))
        ->map(fn (array $row, int $k) => [
            '_i' => $k,
            'image' => $row['image'] ?? '',
            'badge' => $row['badge'] ?? '',
            'title' => $row['title'] ?? '',
            'subtitle' => $row['subtitle'] ?? '',
            'button' => ($row['button'] ?? '') !== '' ? $row['button'] : __('Shop now'),
            'link' => \App\Support\HeroSlides::safeUrl($row['link'] ?? '') ?: route('shop'),
        ])
        ->values()
        ->all();

    if ($heroSlides === []) {
        $heroSlides = array_map(fn (array $slide) => $slide + ['link' => route('shop'), '_i' => null], [
            ['image' => 'https://images.unsplash.com/photo-1509631179647-0177331693ae?q=80&w=2070&auto=format&fit=crop', 'badge' => 'NEW ARRIVALS', 'title' => 'LEATHER BACKPACK', 'subtitle' => 'LEATHER BAG', 'button' => 'SHOP NOW'],
            ['image' => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?q=80&w=2070&auto=format&fit=crop', 'badge' => 'SPECIAL', 'title' => 'PREMIUM LOAFER', 'subtitle' => 'FOOTWEAR', 'button' => 'SHOP NOW'],
            ['image' => 'https://images.unsplash.com/photo-1560769629-975ec94e6a86?q=80&w=2070&auto=format&fit=crop', 'badge' => 'NEW ARRIVALS', 'title' => 'URBAN SNEAKERS', 'subtitle' => 'SNEAKERS', 'button' => 'DISCOVER'],
        ]);
    }

    // Promo tiles: the rows from Page Settings → Home, else the home promo banner
    // images from Settings (how this theme was fed before the editor existed).
    $promos = collect(theme_rows('promos'))
        ->map(fn (array $row) => \App\Support\SiteEditor::localizeRow($row))
        ->filter(fn (array $row) => filled($row['image'] ?? null))
        ->map(fn (array $row, int $k) => [
            '_i' => $k,
            'image' => $row['image'],
            'alt' => $row['alt'] ?? '',
            'link' => \App\Support\HeroSlides::safeUrl($row['link'] ?? '') ?: route('shop'),
        ])
        ->values()
        ->all();

    if ($promos === []) {
        $promos = collect([
            \App\Models\Setting::get('home_promo_banner_1'),
            \App\Models\Setting::get('home_promo_banner_2'),
            \App\Models\Setting::get('home_promo_banner_3'),
        ])->filter()->map(fn ($image) => ['image' => $image, 'link' => route('shop'), '_i' => null])->values()->all();
    }

    // Editor markers for one field of a slide / promo that is a real saved row.
    $sf = fn (array $slide, string $field) => ($slide['_i'] ?? null) === null ? '' : \App\Support\SiteEditor::attr($heroKey, $slide['_i'], $field);
    $sample = 'https://images.unsplash.com/photo-1509631179647-0177331693ae?q=80&w=2070&auto=format&fit=crop';

    // Products off (Settings → Features): the home page carries no product
    // sections, so skip the queries too and hand the partials empty lists.
    $productsEnabled = \App\Support\Features::enabled('products');
    $none = collect();

    $with = ['categories.page', 'brand', 'tags', 'page', 'flashDeals'];

    $featured = ! $productsEnabled ? $none : \App\Models\Product::active()->featured()
        ->with($with)->withSoldQuantity()->orderBy('sort_order')->limit(8)->get();

    // Top categories: the picture-card row near the top. Its own flag (Admin → Categories →
    // "Top category"), separate from Featured, which drives the product rows further down.
    $topCategories = ! $productsEnabled ? $none : \App\Models\ProductCategory::active()
        ->where('top_category', true)
        ->with('page')
        ->orderBy('sort_order')
        ->get()
        ->filter(fn ($category) => $category->page !== null);

    $newArrivals = ! $productsEnabled ? $none : \App\Models\Product::active()->with($with)->withSoldQuantity()->latest()->limit(8)->get();

    // Ranked by total units sold on non-cancelled orders.
    $bestSellers = ! $productsEnabled ? $none : \App\Models\Product::active()->with($with)->withSoldQuantity()
        ->whereHas('orderItems', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', '!=', 'cancelled')))
        ->orderByDesc('sold_quantity')->limit(8)->get();

    // Digital products (PDF / Word / video downloads): a row of their own below the category rows.
    $digitalProducts = ! $productsEnabled ? $none : \App\Models\Product::active()->digital()->with($with)->withSoldQuantity()->orderBy('sort_order')->latest()->limit(8)->get();

    $homeBrands = ! $productsEnabled ? $none : \App\Models\ProductBrand::active()->orderBy('sort_order')->take(10)->get();

    // Featured categories: every one of them gets its own product row — no limit.
    $homeCategories = ! $productsEnabled ? $none : \App\Models\ProductCategory::active()
        ->where('featured', true)
        ->with(['page', 'products' => fn ($q) => $q->active()->with($with)->withSoldQuantity()->orderBy('sort_order')->limit(8)])
        ->orderBy('sort_order')
        ->get()
        ->filter(fn ($category) => $category->page !== null && $category->products->isNotEmpty());
@endphp

@include('theme-modern_ecommerce::partials._header')

<main>
    @include('theme-modern_ecommerce::partials._home-hero')

    @include('theme-modern_ecommerce::partials._home-promos')

    @if ($productsEnabled)
        @include('theme-modern_ecommerce::partials._home-top-categories')

        @include('theme-modern_ecommerce::partials._home-product-rows')
    @endif

    @include('theme-modern_ecommerce::partials._home-trust')

    @include('theme-modern_ecommerce::partials._home-cms-sections')
</main>

@include('theme-modern_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
