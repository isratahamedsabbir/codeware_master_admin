{{--
    Home page — promo tiles (Admin → home promo banners).
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares are in scope here.
--}}
    {{-- Promo tiles (Admin → home promo banners) --}}
    @if ($promos !== [] || $editing)
        <section class="mx-auto max-w-[1400px] px-4 py-12 sm:px-8">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 lg:gap-7" {!! \App\Support\SiteEditor::list($promoKey, 'promo tile', [
                ['name' => 'alt', 'label' => 'Name'],
                ['name' => 'link', 'label' => 'Link'],
                ['name' => 'image', 'label' => 'Image', 'type' => 'media', 'size' => [800, 450]],
            ], 3, ['alt' => 'New promo', 'link' => '/shop', 'image' => $sample]) !!}>
                @foreach ($promos as $promo)
                    <a href="{{ $promo['link'] }}" {!! ($promo['_i'] ?? null) === null ? '' : \App\Support\SiteEditor::row($promo['_i']) !!} class="group/promo relative block aspect-[16/9] overflow-hidden rounded-2xl transition-all duration-500 hover:-translate-y-2 hover:shadow-2xl">
                        <img decoding="async" src="{{ $promo['image'] }}" alt="{{ ($promo['alt'] ?? '') !== '' ? $promo['alt'] : __('Promotion').' '.$loop->iteration }}" loading="lazy"
                            class="h-full w-full object-cover transition-transform duration-700 group-hover/promo:scale-110">
                        <span class="absolute inset-0 bg-black/5 transition-colors duration-300 group-hover/promo:bg-black/0"></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
