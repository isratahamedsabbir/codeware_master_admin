@php
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    $siteIcon = \App\Models\Setting::get('site_icon');
    $contactPhone = \App\Models\Setting::get('contact_phone');
    $currentUrl = url()->current();

    $headerCategories = \App\Models\ProductCategory::active()
        ->with('page')
        ->orderBy('sort_order')
        ->get()
        ->filter(fn ($category) => $category->page !== null);

    // The dropdown shows top-level categories, each expandable into its
    // children. A child whose parent isn't listed (inactive / no page) is
    // promoted to the top level so it never disappears.
    $headerCategoryIds = $headerCategories->pluck('id')->flip();
    $headerChildrenByParent = $headerCategories
        ->filter(fn ($category) => $category->parent_id && $headerCategoryIds->has($category->parent_id))
        ->groupBy('parent_id');
    $headerTopCategories = $headerCategories
        ->reject(fn ($category) => $category->parent_id && $headerCategoryIds->has($category->parent_id));

    // Both the desktop nav and the mobile menu list featured categories only,
    // and their dropdowns hold featured children only, at every level.
    $featuredChildrenByParent = $headerChildrenByParent->map(fn ($children) => $children->where('featured', true)->values());

    $headerBrands = \App\Models\ProductBrand::active()
        ->orderBy('sort_order')
        ->get();

    // With the Products feature off there is no catalogue to browse, so the
    // category/brand menus, favorites link and product search all go with it.
    $productsEnabled = \App\Support\Features::enabled('products');

    if (! $productsEnabled) {
        $headerCategories = collect();
        $headerTopCategories = collect();
        $headerBrands = collect();
    }

    $languages = \App\Support\Locale::active();
    $currentLocale = \App\Support\Locale::current();
    $languageSwitcherEnabled = (bool) \App\Models\Setting::get('language_switcher_enabled', true);

    // The Flash Deals button only exists while a deal is actually running, so the
    // nav never links to an empty page.
    $hasLiveFlashDeal = \App\Support\Features::enabled('flash-deals')
        && \App\Models\FlashDeal::live()->whereHas('products', fn ($q) => $q->active())->exists();
@endphp

<header class="sticky top-0 z-40" x-data="{ searchOpen: false }" @keydown.escape.window="searchOpen = false">
    <div class="bg-sf-header text-sf-header-text">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <label for="mobile-menu" class="cursor-pointer rounded-md p-2 text-sf-header-text hover:bg-white/10 md:hidden" aria-label="{{ __('Menu') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </label>

                <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2">
                    @if ($siteIcon && \App\Support\SiteEditor::toggleOn('classic_ecommerce', 'logo'))
                        <img decoding="async" src="{{ versioned_asset($siteIcon) }}" alt="{{ $siteName }}" width="120" height="36" class="h-9 w-auto">
                    @endif
                    <span class="truncate text-lg font-bold text-sf-header-text {{ \App\Support\SiteEditor::toggleOn('classic_ecommerce', 'brand_text') ? '' : 'sr-only' }}" {!! \App\Support\SiteEditor::attr('site_name') !!}>{{ $siteName }}</span>
                </a>
            </div>

            <div class="relative hidden flex-1 max-w-xl md:block">
                @if ($productsEnabled)<livewire:frontend.header-search :key="'header-search'" />@endif
            </div>

            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                @if ($productsEnabled)
                    {{-- Mobile only: toggles just the search bar below the header (not the menu drawer). --}}
                    <button type="button" class="cursor-pointer rounded-full p-2 text-sf-header-text hover:bg-white/10 md:hidden" aria-label="{{ __('Search') }}"
                        :aria-expanded="searchOpen"
                        @click="searchOpen = ! searchOpen; if (searchOpen) $nextTick(() => $refs.mobileSearch.querySelector('input')?.focus())">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                        </svg>
                    </button>
                @endif
                {{-- Kept in editing mode even when blank, or a cleared number could never be typed back. --}}
                @if ($contactPhone || \App\Support\SiteEditor::active(request()))
                    <a href="tel:{{ $contactPhone }}"
                        class="hidden items-center gap-1.5 text-base font-semibold text-sf-header-text/80 transition-colors hover:text-sf-header-text lg:flex"
                        aria-label="{{ __('Call us') }}" title="{{ $contactPhone }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                        </svg>
                        <span class="whitespace-nowrap" {!! \App\Support\SiteEditor::attr('contact_phone') !!}>{{ $contactPhone ?: __('Add a phone number') }}</span>
                    </a>
                @endif
                @if ($languageSwitcherEnabled && $languages->count() > 1)
                    <details class="group relative">
                        <summary
                            class="flex cursor-pointer list-none items-center gap-1.5 rounded-full bg-white/10 px-3 py-2 text-sm font-semibold text-sf-header-text transition hover:bg-white/20 [&::-webkit-details-marker]:hidden"
                            aria-label="{{ __('Change language') }}">
                            <span class="text-xs font-bold uppercase">{{ $currentLocale }}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                            </svg>
                        </summary>
                        <div class="absolute right-0 top-full z-50 mt-2 w-44 rounded-card border border-zinc-100 bg-white py-1.5 shadow-[0_8px_24px_rgba(0,0,0,0.08)]">
                            @foreach ($languages as $language)
                                <a href="{{ request()->fullUrlWithQuery(['lang' => $language->code]) }}"
                                    class="flex items-center gap-2 px-3.5 py-2 text-sm font-semibold transition-colors {{ $language->code === $currentLocale ? 'text-brand' : 'text-zinc-700 hover:bg-gray-50 hover:text-brand' }}">
                                    @if ($language->flag)
                                        <span>{{ $language->flag }}</span>
                                    @endif
                                    <span class="flex-1 truncate">{{ $language->native_name ?: $language->name }}</span>
                                    @if ($language->code === $currentLocale)
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
                <livewire:frontend.wishlist-count :key="'wishlist-count'" />

                @auth
                    <details class="group relative">
                        {{-- Signed in: just the avatar circle (photo, or initials). --}}
                        <summary
                            class="flex cursor-pointer list-none rounded-full ring-2 ring-white/70 transition hover:ring-white group-open:ring-white [&::-webkit-details-marker]:hidden"
                            aria-label="{{ __('My account') }}" title="{{ auth()->user()->name }}">
                            @if (auth()->user()->photo_url)
                                <img decoding="async" src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}" class="h-9 w-9 rounded-full object-cover">
                            @else
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-xs font-bold uppercase text-brand">
                                    {{ auth()->user()->initials() }}
                                </span>
                            @endif
                        </summary>
                        <div class="absolute right-0 top-full z-50 mt-2 w-52 rounded-card border border-zinc-100 bg-white py-1.5 shadow-[0_8px_24px_rgba(0,0,0,0.08)]">
                            <p class="border-b border-zinc-100 px-3.5 py-2">
                                <span class="block truncate text-sm font-bold text-sf-text">{{ auth()->user()->name }}</span>
                                <span class="block truncate text-xs text-gray-500">{{ auth()->user()->email }}</span>
                            </p>
                            <a href="{{ route('account.dashboard') }}" class="block px-3.5 py-2 text-sm font-semibold text-zinc-700 transition-colors hover:bg-gray-50 hover:text-brand">{{ __('My Account') }}</a>
                            <a href="{{ route('account.orders') }}" class="block px-3.5 py-2 text-sm font-semibold text-zinc-700 transition-colors hover:bg-gray-50 hover:text-brand">{{ __('My Orders') }}</a>
                            <a href="{{ route('account.profile') }}" class="block px-3.5 py-2 text-sm font-semibold text-zinc-700 transition-colors hover:bg-gray-50 hover:text-brand">{{ __('Profile') }}</a>
                            <a href="{{ route('account.password') }}" class="block px-3.5 py-2 text-sm font-semibold text-zinc-700 transition-colors hover:bg-gray-50 hover:text-brand">{{ __('Change password') }}</a>
                            <a href="{{ route('account.delete') }}" class="block px-3.5 py-2 text-sm font-semibold text-zinc-700 transition-colors hover:bg-gray-50 hover:text-brand">{{ __('Delete account') }}</a>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-zinc-100 pt-1">
                                @csrf
                                <button type="submit" class="block w-full px-3.5 py-2 text-left text-sm font-semibold text-red-600 transition-colors hover:bg-red-50">{{ __('Log out') }}</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}"
                        class="hidden items-center gap-1.5 rounded-full bg-white px-4 py-2 text-sm font-semibold text-brand transition hover:bg-white/90 sm:flex">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                        <span>{{ __('Sign in') }}</span>
                    </a>
                @endauth
            </div>
        </div>
    </div>

    @if ($productsEnabled)
        <div x-show="searchOpen" x-cloak x-transition.opacity x-ref="mobileSearch" class="border-b border-gray-100 bg-white px-4 py-3 md:hidden">
            <livewire:frontend.header-search :on-dark="false" :key="'header-search-mobile-bar'" />
        </div>
    @endif

    @if ($menuItems->isNotEmpty() || $headerTopCategories->where('featured', true)->isNotEmpty() || $headerBrands->where('featured', true)->isNotEmpty() || $hasLiveFlashDeal)
        <nav class="hidden border-b border-gray-100 bg-sf-nav shadow-sm md:block">
            {{-- justify-evenly: however many items there are, they share the full row
                 equally, so the bar looks finished with 5 links or 15. --}}
            <div class="relative mx-auto flex max-w-7xl items-center" x-data="{
                    canLeft: false,
                    canRight: false,
                    update() {
                        const t = this.$refs.track;
                        this.canLeft = t.scrollLeft > 1;
                        this.canRight = t.scrollLeft + t.clientWidth < t.scrollWidth - 1;
                    },
                    slide(direction) {
                        const t = this.$refs.track;
                        t.scrollBy({ left: direction * t.clientWidth * 0.6, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                    },
                }"
                x-init="$nextTick(() => { update(); const ro = new ResizeObserver(() => update()); ro.observe($refs.track); ro.observe($refs.track.firstElementChild); })">
                @if ($hasLiveFlashDeal)
                    {{-- Playful on purpose: a soft pulsing glow, a light streak sweeping
                         across, and the bolt flicking. Inline (not theme.css) so it needs
                         no asset rebuild; all of it stops for reduced-motion users. --}}
                    <style>
                        .flash-deal-btn { position: relative; overflow: hidden; animation: flash-deal-glow 2s ease-in-out infinite; }
                        .flash-deal-btn:hover { transform: scale(1.06); }
                        .flash-deal-btn::after { content: ''; position: absolute; inset: 0; width: 40%; transform: translateX(-150%) skewX(-20deg); background: linear-gradient(90deg, transparent, rgb(255 255 255 / .55), transparent); animation: flash-deal-shine 2.8s ease-in-out infinite; pointer-events: none; }
                        .flash-deal-bolt { animation: flash-deal-bolt 1.4s ease-in-out infinite; transform-origin: center; }
                        @keyframes flash-deal-glow { 0%, 100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--color-sale) 45%, transparent); } 50% { box-shadow: 0 0 0 7px color-mix(in srgb, var(--color-sale) 0%, transparent); } }
                        @keyframes flash-deal-shine { 0%, 55% { transform: translateX(-150%) skewX(-20deg); } 100% { transform: translateX(400%) skewX(-20deg); } }
                        @keyframes flash-deal-bolt { 0%, 60%, 100% { transform: scale(1) rotate(0); } 70% { transform: scale(1.25) rotate(-12deg); } 80% { transform: scale(1.1) rotate(10deg); } 90% { transform: scale(1.2) rotate(-6deg); } }
                        @media (prefers-reduced-motion: reduce) { .flash-deal-btn, .flash-deal-btn::after, .flash-deal-bolt { animation: none; } .flash-deal-btn:hover { transform: none; } }
                    </style>
                    <div class="shrink-0 ps-4 pe-1 sm:ps-6">
                        <a href="{{ route('flash-deals') }}"
                            class="flash-deal-btn inline-flex items-center gap-1.5 rounded-full bg-sale px-4 py-1.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90 {{ request()->routeIs('flash-deals') ? 'ring-2 ring-offset-2 ring-sale/40' : '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="flash-deal-bolt h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ __('Flash Deals') }}</span>
                        </a>
                    </div>
                @endif
                <div class="relative min-w-0 flex-1">
                <div x-cloak x-show="canLeft" x-transition.opacity.duration.200ms
                    class="pointer-events-none absolute inset-y-0 left-0 bg-gradient-to-r z-20 flex w-14 items-center justify-start ps-2 from-white via-white/95 to-transparent">
                    <button type="button" @click="slide(-1)" aria-label="{{ __('Scroll menu left') }}"
                        class="pointer-events-auto flex h-8 w-8 items-center justify-center rounded-full border border-zinc-200 bg-white text-brand shadow-sm transition hover:border-brand hover:bg-brand hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 15.71a1 1 0 0 1-1.42 0l-5-5a1 1 0 0 1 0-1.42l5-5a1 1 0 1 1 1.42 1.42L8.5 10l4.29 4.29a1 1 0 0 1 0 1.42Z" clip-rule="evenodd"/></svg>
                    </button>
                </div>
                <div x-cloak x-show="canRight" x-transition.opacity.duration.200ms
                    class="pointer-events-none absolute inset-y-0 right-0 bg-gradient-to-l z-20 flex w-14 items-center justify-end pe-2 from-white via-white/95 to-transparent">
                    <button type="button" @click="slide(1)" aria-label="{{ __('Scroll menu right') }}"
                        class="pointer-events-auto flex h-8 w-8 items-center justify-center rounded-full border border-zinc-200 bg-white text-brand shadow-sm transition hover:border-brand hover:bg-brand hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 4.29a1 1 0 0 1 1.42 0l5 5a1 1 0 0 1 0 1.42l-5 5a1 1 0 1 1-1.42-1.42L11.5 10 7.21 5.71a1 1 0 0 1 0-1.42Z" clip-rule="evenodd"/></svg>
                    </button>
                </div>
                <div x-ref="track" @scroll.passive="update(); $dispatch('nav-scroll')" class="no-scrollbar overflow-x-auto overscroll-x-contain scroll-smooth">
            <ul class="flex w-max min-w-full flex-nowrap items-center justify-between px-4 sm:px-6 [&>li]:shrink-0 [&>li]:whitespace-nowrap">
                @foreach ($menuItems as $menuItem)
                    <li>
                        <a href="{{ url($menuItem->url) }}"
                            class="inline-block px-3 py-3.5 text-[15px] font-semibold transition-colors {{ url($menuItem->url) === $currentUrl ? 'text-brand' : 'text-sf-nav-text hover:text-brand' }}">
                            {{ $menuItem->label }}
                        </a>
                    </li>
                @endforeach
                {{-- The featured categories, right after the admin-managed links, one
                     per item (the rest stay in the mobile menu and the shop page). One with children gets a chevron and a dropdown that
                     opens on hover (or tap); the branch inside reuses the same
                     expandable rows as the mobile menu. --}}
                @foreach ($headerTopCategories->where('featured', true) as $category)
                    @php $categoryChildren = $featuredChildrenByParent->get($category->id, collect()); @endphp
                    <li>
                        @if ($categoryChildren->isEmpty())
                            <a href="{{ route('shop', ['category' => $category->slug]) }}"
                                class="inline-block px-3 py-3.5 text-[15px] font-semibold transition-colors {{ request()->routeIs('shop') && request('category') === $category->slug ? 'text-brand' : 'text-sf-nav-text hover:text-brand' }}">
                                {{ $category->name }}
                            </a>
                        @else
                            {{-- The panel is position:fixed (placed from the anchor's rect) because the
                                 bar scrolls sideways, and overflow-x clips an absolute child. --}}
                            <div x-data="{
                                    open: false, top: 0, left: 0,
                                    place() {
                                        const r = this.$refs.anchor.getBoundingClientRect();
                                        this.top = r.bottom;
                                        this.left = Math.max(8, Math.min(r.left, window.innerWidth - 264));
                                    },
                                }" @mouseenter="place(); open = true" @mouseleave="open = false"
                                @click.outside="open = false" @keydown.escape.window="open = false"
                                @nav-scroll.window="open = false" @scroll.window="open = false" class="relative">
                                <div x-ref="anchor" class="flex items-center">
                                    <a href="{{ route('shop', ['category' => $category->slug]) }}"
                                        :class="{ 'text-brand': open }"
                                        class="py-3.5 ps-3 text-[15px] font-semibold text-sf-nav-text transition-colors hover:text-brand">{{ $category->name }}</a>
                                    <button type="button" @click="place(); open = !open" :aria-expanded="open"
                                        aria-label="{{ __('Show :name subcategories', ['name' => $category->name]) }}"
                                        class="cursor-pointer py-3.5 pe-3 ps-1 text-zinc-500 transition-colors hover:text-brand">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>
                                <div x-show="open" x-cloak x-transition :style="{ top: top + 'px', left: left + 'px' }"
                                    class="fixed z-50 flex w-64 max-h-[min(24rem,60vh)] flex-col rounded-b-lg rounded-tr-lg border border-gray-100 bg-white py-1.5 shadow-[0_8px_24px_rgba(0,0,0,0.08)]">
                                    <div class="min-h-0 overflow-y-auto overscroll-contain">
                                        @foreach ($categoryChildren as $child)
                                            @include('theme-classic_ecommerce::partials._header-category-item', [
                                                'category' => $child,
                                                'childrenByParent' => $featuredChildrenByParent,
                                                'depth' => 0,
                                            ])
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
                {{-- Featured brands follow the categories, as plain links. --}}
                @foreach ($headerBrands->where('featured', true) as $brand)
                    <li>
                        <a href="{{ route('shop', ['brand' => $brand->slug]) }}"
                            class="inline-block px-3 py-3.5 text-[15px] font-semibold transition-colors {{ request()->routeIs('shop') && request('brand') === $brand->slug ? 'text-brand' : 'text-sf-nav-text hover:text-brand' }}">
                            {{ $brand->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
                </div>
                </div>
            </div>
        </nav>
    @endif

    <input type="checkbox" id="mobile-menu" class="peer hidden">
    <div class="hidden border-b border-gray-100 bg-white px-4 py-4 peer-checked:block md:hidden">
        <nav class="flex flex-col">
            {{-- Same items and order as the desktop nav: flash deal, menu links,
                 then the featured categories (each expandable into its featured
                 children) and the featured brands. --}}
            @if ($hasLiveFlashDeal)
                <a href="{{ route('flash-deals') }}" class="rounded-md px-3 py-2.5 text-sm font-bold text-sale transition-colors hover:bg-gray-50">⚡ {{ __('Flash Deals') }}</a>
            @endif
            @foreach ($menuItems ?? [] as $menuItem)
                <a href="{{ url($menuItem->url) }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ $menuItem->label }}</a>
            @endforeach
            @foreach ($headerTopCategories->where('featured', true) as $category)
                @php $categoryChildren = $featuredChildrenByParent->get($category->id, collect()); @endphp
                @if ($categoryChildren->isEmpty())
                    <a href="{{ route('shop', ['category' => $category->slug]) }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ $category->name }}</a>
                @else
                    <div x-data="{ open: false }">
                        <div class="flex items-center">
                            <a href="{{ route('shop', ['category' => $category->slug]) }}" class="min-w-0 flex-1 truncate rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ $category->name }}</a>
                            <button type="button" @click="open = ! open" :aria-expanded="open"
                                aria-label="{{ __('Show :name subcategories', ['name' => $category->name]) }}"
                                class="me-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-gray-50 hover:text-brand">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" /></svg>
                            </button>
                        </div>
                        <div x-show="open" x-collapse x-cloak class="pb-2">
                            @foreach ($categoryChildren as $child)
                                @include('theme-classic_ecommerce::partials._header-category-item', [
                                    'category' => $child,
                                    'childrenByParent' => $featuredChildrenByParent,
                                    'depth' => 0,
                                ])
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
            @foreach ($headerBrands->where('featured', true) as $brand)
                <a href="{{ route('shop', ['brand' => $brand->slug]) }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ $brand->name }}</a>
            @endforeach
            @if ($productsEnabled)
                <a href="{{ route('favorites') }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ __('My favorites') }}</a>
            @endif
            <a href="{{ route('cart') }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ __('My cart') }}</a>
            @auth
                <p class="px-3 pb-1 pt-3 text-xs font-bold uppercase tracking-wide text-zinc-500">{{ __('My account') }}</p>
                <a href="{{ route('account.dashboard') }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ __('My Account') }}</a>
                <a href="{{ route('account.orders') }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ __('My Orders') }}</a>
                <a href="{{ route('account.profile') }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ __('Profile') }}</a>
                <a href="{{ route('account.password') }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ __('Change password') }}</a>
                <a href="{{ route('account.delete') }}" class="rounded-md px-3 py-2.5 text-sm font-semibold text-sf-text transition-colors hover:bg-gray-50 hover:text-brand">{{ __('Delete account') }}</a>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="w-full rounded-full bg-red-50 px-5 py-2.5 text-center text-sm font-semibold text-red-600 transition hover:bg-red-100">{{ __('Log out') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="mt-2 rounded-full bg-sf-button px-5 py-2.5 text-center text-sm font-semibold text-sf-button-text transition hover:opacity-90">{{ __('Sign in') }}</a>
            @endauth
        </nav>
    </div>
</header>
