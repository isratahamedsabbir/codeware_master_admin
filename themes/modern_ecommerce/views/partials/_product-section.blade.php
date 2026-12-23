{{--
    A titled grid of product cards. $title, $titleAttr, $products, $viewAll (defaults to the shop).
    Renders nothing for an empty list, so callers never have to guard it.
--}}
@if ($products->isNotEmpty())
    <section class="mx-auto max-w-[1400px] px-4 py-10 sm:px-8 sm:py-12">
        @include('theme-modern_ecommerce::partials._section-heading', [
            'title' => $title,
            'titleAttr' => $titleAttr ?? '',
            'viewAll' => $viewAll ?? route('shop'),
        ])
        <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $product)
                @include('theme-modern_ecommerce::partials._product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
@endif
