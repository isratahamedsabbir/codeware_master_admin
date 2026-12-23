{{--
    Home page — the product rows, in the same order as the classic storefront:
    featured → best sellers → advertisement → new arrivals → brands → one row per
    featured category (no limit) → digital downloads.
    Included by views/index.blade.php, which prepares $featured, $bestSellers,
    $newArrivals, $homeBrands, $homeCategories and $digitalProducts.
--}}
@include('theme-modern_ecommerce::partials._product-section', [
    'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'featured_title', __('Featured products')),
    'titleAttr' => \App\Support\SiteEditor::attr('theme_modern_ecommerce_featured_title'),
    'products' => $featured,
])

@include('theme-modern_ecommerce::partials._product-section', [
    'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'best_selling_title', __('Best selling')),
    'titleAttr' => \App\Support\SiteEditor::attr('theme_modern_ecommerce_best_selling_title'),
    'products' => $bestSellers,
])

{{-- The advertisement banner row sits right after Best selling, before New arrivals. --}}
@include('theme-modern_ecommerce::partials._home-advertisement')

@include('theme-modern_ecommerce::partials._product-section', [
    'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'new_arrival_title', __('New arrival')),
    'titleAttr' => \App\Support\SiteEditor::attr('theme_modern_ecommerce_new_arrival_title'),
    'products' => $newArrivals,
])

@include('theme-modern_ecommerce::partials._home-brands')

@foreach ($homeCategories as $category)
    @include('theme-modern_ecommerce::partials._product-section', [
        'title' => $category->name,
        'products' => $category->products,
        'viewAll' => route('shop', ['category' => $category->slug]),
    ])
@endforeach

@include('theme-modern_ecommerce::partials._product-section', [
    'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'digital_title', __('Digital products')),
    'titleAttr' => \App\Support\SiteEditor::attr('theme_modern_ecommerce_digital_title'),
    'products' => $digitalProducts,
    'viewAll' => route('shop', ['type' => 'digital']),
])
