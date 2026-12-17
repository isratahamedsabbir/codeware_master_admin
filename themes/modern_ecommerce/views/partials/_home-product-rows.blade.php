{{--
    Home page — product rows (new arrivals, best sellers, then one row per featured category).
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares are in scope here.
--}}
    @include('theme-modern_ecommerce::partials._product-section', ['title' => \App\Support\SiteEditor::text('modern_ecommerce', 'new_arrival_title', __('New arrival')), 'titleAttr' => \App\Support\SiteEditor::attr('theme_modern_ecommerce_new_arrival_title'), 'products' => $newArrivals])
    @include('theme-modern_ecommerce::partials._product-section', ['title' => \App\Support\SiteEditor::text('modern_ecommerce', 'best_selling_title', __('Best selling')), 'titleAttr' => \App\Support\SiteEditor::attr('theme_modern_ecommerce_best_selling_title'), 'products' => $bestSellers])

    @foreach ($homeCategories as $category)
        @include('theme-modern_ecommerce::partials._product-section', [
            'title' => $category->name,
            'products' => $category->products,
            'viewAll' => route('shop', ['category' => $category->slug]),
        ])
    @endforeach

    @if ($digitalProducts->isNotEmpty())
        @include('theme-modern_ecommerce::partials._product-section', [
            'title' => __('Digital products'),
            'products' => $digitalProducts,
            'viewAll' => route('shop', ['type' => 'digital']),
        ])
    @endif
