{{--
    Home page — shop by category.
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares are in scope here.
--}}
    {{-- Shop by category --}}
    @if ($homeCategories->isNotEmpty())
        <section class="mx-auto max-w-[1400px] px-4 py-10 sm:px-8 sm:py-12">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-3">
                <h2 class="relative pb-2.5 text-[1.35rem] font-extrabold uppercase tracking-tight text-[#1a1a1a] sm:text-[1.6rem]">
                    <span {!! \App\Support\SiteEditor::attr('theme_modern_ecommerce_shop_by_category_title') !!}>{{ \App\Support\SiteEditor::text('modern_ecommerce', 'shop_by_category_title', __('Shop by category')) }}</span>
                    <span class="absolute bottom-0 left-0 h-[3px] w-[50px]" style="background: var(--me-accent)"></span>
                </h2>
                <a href="{{ route('shop') }}" class="group inline-flex items-center gap-1.5 pb-1 text-[0.7rem] font-bold uppercase tracking-widest text-gray-500 transition hover:text-[var(--me-accent)]">
                    <span {!! \App\Support\SiteEditor::attr('theme_modern_ecommerce_view_all_label') !!}>{{ \App\Support\SiteEditor::text('modern_ecommerce', 'view_all_label', __('View all')) }}</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="transition group-hover:translate-x-1"><path d="M5 12h14M12 5l7 7-7 7" /></svg>
                </a>
            </div>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($homeCategories as $category)
                    @php($tile = $category->products->first()?->featured_image)
                    <a href="{{ route('shop', ['category' => $category->slug]) }}"
                        class="group/cat relative flex aspect-[4/5] flex-col justify-end overflow-hidden rounded-2xl bg-[#f1f2f4] p-5 sm:aspect-[4/3] lg:aspect-[3/4]">
                        @if ($tile)
                            <img decoding="async" src="{{ $tile }}" alt="{{ $category->name }}" loading="lazy"
                                class="absolute inset-0 h-full w-full object-cover opacity-90 transition-transform duration-700 group-hover/cat:scale-110">
                        @endif
                        <span class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent"></span>
                        <span class="relative text-lg font-black uppercase tracking-tight text-white sm:text-xl">{{ $category->name }}</span>
                        <span class="relative mt-1 text-[0.65rem] font-bold uppercase tracking-[0.25em] text-white/70">{{ __('Shop now') }} →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
