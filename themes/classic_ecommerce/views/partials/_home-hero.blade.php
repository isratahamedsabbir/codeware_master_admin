{{--
    Home page — hero: the main banner slider plus the two promo tiles.
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares ($heroSlides, $homeCategories, $sections, …) are in scope here.
--}}
    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6">
        {{-- The 3-up hero (main banner + two stacked promos) starts at xl, not lg.
             At lg (1024px) the main banner was still two columns of a 3-column grid
             — about 590px wide and 440px tall — so a 1200x440 crop was being pushed
             through a portrait-shaped box and lost most of its middle. Between lg
             and xl the promos sit side by side under a full-width banner instead,
             which is what the stacking order already did below lg. --}}
        @php
            // A promo tile with no uploaded image is left out rather than drawn as
            // an empty gradient block; with neither, the main banner takes the full
            // width. One tile alone fills the whole side column.
            // While editing, both slots are drawn so an empty one can be given a picture.
            $promos = array_values(array_filter([
                ['n' => 1, 'image' => $promoImage1, 'label' => __('New arrivals'), 'url' => $promoLink('theme_classic_ecommerce_promo_1_link')],
                ['n' => 2, 'image' => $promoImage2, 'label' => __('Best deals'), 'url' => $promoLink('theme_classic_ecommerce_promo_2_link')],
            ], fn ($promo) => $editing || filled($promo['image'])));
        @endphp
        <section class="mt-6 grid w-full grid-cols-1 gap-4 xl:h-[440px] {{ $promos !== [] ? 'xl:grid-cols-3' : '' }}">
            <a href="{{ $heroSlides[0]['url'] ?? ($productsEnabled ? route('shop') : url('/')) }}"
                {!! \App\Support\SiteEditor::list($heroKey, 'slide', [
                    ['name' => 'image', 'label' => 'Image', 'type' => 'media', 'size' => [1632, 880]],
                    ['name' => 'title', 'label' => 'Title'],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                    ['name' => 'link', 'label' => 'Link (e.g. /shop)'],
                ], \App\Support\HeroSlides::MAX, ['image' => 'https://images.unsplash.com/photo-1509631179647-0177331693ae?q=80&w=2070&auto=format&fit=crop', 'title' => 'New slide', 'description' => 'Tell visitors what this slide is about.', 'link' => '/shop'], 'pill') !!}
                @if (count($heroSlides) > 1)
                    :href="links[active]"
                    x-data="{
                        active: 0,
                        count: {{ count($heroSlides) }},
                        links: @js(array_column($heroSlides, 'url')),
                        timer: null,
                        start() { this.stop(); this.timer = setInterval(() => this.go(this.active + 1), 5000); },
                        stop() { clearInterval(this.timer); },
                        go(i) { this.active = (i + this.count) % this.count; },
                        startX: null, moved: false,
                        down(e) { this.startX = e.clientX; this.moved = false; },
                        up(e) {
                            if (this.startX === null) return;
                            const dx = e.clientX - this.startX;
                            this.startX = null;
                            if (Math.abs(dx) > 40) { this.moved = true; this.go(this.active + (dx < 0 ? 1 : -1)); }
                        },
                    }"
                    x-init="start()"
                    @mouseenter="stop()" @mouseleave="start(); startX = null"
                    @pointerdown="down($event)" @pointerup="up($event)" @pointercancel="startX = null"
                    @dragstart.prevent
                    @click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false; }"
                @endif
                class="group/hero relative block aspect-[1200/440] touch-pan-y select-none cursor-grab overflow-hidden rounded-card xl:aspect-auto xl:h-full {{ $promos !== [] ? 'xl:col-span-2' : '' }}">
                @if ($heroSlides !== [])
                    @foreach ($heroSlides as $i => $slide)
                        @php $hasText = $editing || filled($slide['title']) || filled($slide['description']); @endphp
                        <div {!! \App\Support\SiteEditor::row($heroIdx[$i] ?? 0) !!}
                            @if (count($heroSlides) > 1)
                                :class="active === {{ $i }} ? '!opacity-100 z-[1]' : 'opacity-0'"
                                :aria-hidden="active !== {{ $i }}"
                            @endif
                            class="absolute inset-0 transition-opacity duration-1000 ease-out {{ $i === 0 ? '' : 'opacity-0' }}">
                            <img decoding="async" src="{{ $slide['image'] }}" alt="{{ $slide['title'] ?: $siteName }}" @if ($i > 0) loading="lazy" @else fetchpriority="high" @endif
                                width="1200" height="440"
                                @if (count($heroSlides) > 1)
                                    :class="active === {{ $i }} ? 'scale-100' : 'scale-105'"
                                @endif
                                class="h-full w-full object-cover transition-transform duration-[1600ms] ease-out">

                            @if ($hasText)
                                {{-- Text only gets a shade behind it when there's text to read. --}}
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/15 to-transparent"></div>
                                <div class="absolute inset-x-0 bottom-0 p-3 pb-7 sm:p-6 sm:pb-12 md:p-10 md:pb-14">
                                    @if (filled($slide['title']) || $editing)
                                        <h2 class="max-w-xl text-base font-bold leading-tight text-white drop-shadow sm:text-2xl md:text-4xl" {!! \App\Support\SiteEditor::attr($heroKey, $heroIdx[$i] ?? 0, 'title') !!}>{{ $slide['title'] ?: __('Add a title') }}</h2>
                                    @endif
                                    @if (filled($slide['description']) || $editing)
                                        <p class="mt-1 line-clamp-2 max-w-lg text-xs text-white/90 drop-shadow sm:mt-2 sm:text-sm md:text-base" {!! \App\Support\SiteEditor::attr($heroKey, $heroIdx[$i] ?? 0, 'description') !!}>{{ $slide['description'] ?: __('Add a description') }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if (count($heroSlides) > 1)
                        <div class="absolute bottom-4 right-6 z-10 flex items-center gap-1.5 md:bottom-8 md:right-8">
                            @foreach ($heroSlides as $i => $slide)
                                <button type="button" @click.prevent="go({{ $i }})" aria-label="{{ __('Slide :n', ['n' => $i + 1]) }}"
                                    :class="active === {{ $i }} ? '!w-6 !bg-white' : 'hover:bg-white/80'"
                                    class="h-2 w-2 rounded-full bg-white/50 transition-all duration-300"></button>
                            @endforeach
                        </div>
                    @endif
                @else
                    {{-- No slides configured: show the site name as visible text so
                         the first screen has a real Largest Contentful Paint
                         element (a bare gradient gives Lighthouse NO_LCP, and
                         PageSpeed then reports no Performance score at all). --}}
                    <div class="flex h-full w-full items-center bg-gradient-to-br from-brand to-emerald-800 px-8 md:px-12">
                        <h1 class="max-w-xl text-3xl font-bold leading-tight text-white md:text-5xl">{{ $siteName }}</h1>
                    </div>
                @endif
                {{-- The hero is image-only; this keeps the page's main heading for
                     search engines and screen readers. --}}
                @if ($heroSlides !== [])
                    <h1 class="sr-only">{{ $siteName }}</h1>
                @endif
            </a>

            @if ($promos !== [])
                <div class="grid gap-4 xl:flex xl:flex-col {{ count($promos) > 1 ? 'grid-cols-2' : 'grid-cols-1' }}" {!! \App\Support\SiteEditor::list(\App\Support\SiteEditor::PROMO_KEY, 'promo tile', [
                    ['name' => 'image', 'label' => 'Image', 'type' => 'media', 'size' => [800, 424]],
                    ['name' => 'link', 'label' => 'Link (e.g. /shop?category=tea)'],
                ], 2, [], 'card', true) !!}>
                    @foreach ($promos as $promo)
                        <a href="{{ $promo['url'] }}" {!! \App\Support\SiteEditor::row($promo['n'] - 1) !!} class="group/promo relative block h-32 overflow-hidden rounded-card sm:h-44 lg:h-56 {{ count($promos) > 1 ? 'xl:h-1/2' : 'xl:h-full' }}">
                            @if (filled($promo['image']))
                                <img src="{{ $promo['image'] }}" alt="{{ $promo['label'] }}" loading="lazy" decoding="async" width="600" height="400" class="h-full w-full object-cover transition duration-500 group-hover/promo:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand to-emerald-800 text-sm font-semibold text-white/80">{{ $promo['label'] }}</div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
