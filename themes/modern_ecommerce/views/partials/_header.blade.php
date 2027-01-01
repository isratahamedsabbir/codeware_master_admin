@php
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    $siteIcon = \App\Models\Setting::get('site_icon');
    $contactPhone = \App\Models\Setting::get('contact_phone');
    $currentUrl = url()->current();
    $menuItems = \App\Support\Frontend::menuItems();
    $editing = \App\Support\SiteEditor::active(request());

    // With the Products feature off there is no catalogue to browse, so the
    // category/brand menus, favorites link and product search all go with it.
    $productsEnabled = \App\Support\Features::enabled('products');
    $ordersEnabled = \App\Support\Features::enabled('orders');

    $headerCategories = ! $productsEnabled ? collect() : \App\Models\ProductCategory::active()
        ->with('page')
        ->orderBy('sort_order')
        ->get()
        ->filter(fn ($category) => $category->page !== null);

    // Top-level categories, each expandable into its children. A child whose
    // parent isn't listed (inactive / no page) is promoted to the top level so
    // it never disappears. Only *featured* ones are listed, at every level.
    $headerCategoryIds = $headerCategories->pluck('id')->flip();
    $headerChildrenByParent = $headerCategories
        ->filter(fn ($category) => $category->parent_id && $headerCategoryIds->has($category->parent_id))
        ->groupBy('parent_id');
    $headerTopCategories = $headerCategories
        ->reject(fn ($category) => $category->parent_id && $headerCategoryIds->has($category->parent_id))
        ->where('featured', true)
        ->values();
    $featuredChildrenByParent = $headerChildrenByParent->map(fn ($children) => $children->where('featured', true)->values());

    $headerBrands = ! $productsEnabled ? collect() : \App\Models\ProductBrand::active()
        ->where('featured', true)
        ->orderBy('sort_order')
        ->get();

    $languages = \App\Support\Locale::active();
    $currentLocale = \App\Support\Locale::current();
    $languageSwitcherEnabled = (bool) \App\Models\Setting::get('language_switcher_enabled', true);

    // The Flash Deals link only exists while a deal is actually running, so the
    // nav never links to an empty page.
    $hasLiveFlashDeal = \App\Support\Features::enabled('flash-deals')
        && \App\Models\FlashDeal::live()->whereHas('products', fn ($q) => $q->active())->exists();

    $navLink = 'block py-4 text-[0.8rem] font-bold uppercase tracking-widest transition-colors hover:text-[var(--me-accent)]';
    $mobileLink = 'block rounded-lg px-3 py-2.5 text-sm font-bold uppercase tracking-widest text-gray-800 hover:bg-gray-50';
    $accountLinks = [
        ['route' => 'account.dashboard', 'label' => __('My Account')],
        ['route' => 'account.orders', 'label' => __('My Orders')],
        ['route' => 'account.profile', 'label' => __('Profile')],
        ['route' => 'account.password', 'label' => __('Change password')],
        ['route' => 'account.delete', 'label' => __('Delete account')],
    ];
@endphp

<header
    x-data="{ open: false, search: false, account: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 50"
    @scroll.window="scrolled = window.scrollY > 50"
    @keydown.escape.window="search = false; account = false"
    class="sticky top-0 z-50 border-b border-gray-100 bg-white/95 shadow-sm backdrop-blur-md transition-all duration-300"
>
    <div class="mx-auto flex max-w-[1400px] items-center justify-between gap-4 px-4 sm:px-8" :class="scrolled ? 'py-1.5' : 'py-3'">
        {{-- Logo --}}
        <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2">
            @if ($siteIcon && \App\Support\SiteEditor::toggleOn('modern_ecommerce', 'logo'))
                <img decoding="async" src="{{ versioned_asset($siteIcon) }}" alt="{{ $siteName }}" width="120" height="48"
                    class="w-auto object-contain transition-all duration-300" :class="scrolled ? 'h-9' : 'h-11 sm:h-12'">
            @elseif (\App\Support\SiteEditor::toggleOn('modern_ecommerce', 'brand_text'))
                <span class="truncate text-2xl font-black italic tracking-tighter text-[#1a1a1a] transition-all duration-300 sm:text-3xl" {!! \App\Support\SiteEditor::attr('site_name') !!}>{{ $siteName }}<span style="color: var(--me-accent)">.</span></span>
            @endif
        </a>

        {{-- Desktop nav --}}
        <nav class="hidden md:block" aria-label="{{ __('Main') }}">
            <ul class="m-0 flex list-none items-center gap-7 p-0">
                @if ($hasLiveFlashDeal)
                    <li>
                        <a href="{{ route('flash-deals') }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-sale px-3.5 py-1.5 text-[0.7rem] font-black uppercase tracking-widest text-white shadow-sm transition hover:opacity-90 {{ request()->routeIs('flash-deals') ? 'ring-2 ring-offset-2 ring-sale/40' : '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd" />
                            </svg>
                            {{ __('Flash Deals') }}
                        </a>
                    </li>
                @endif

                @if ($productsEnabled)
                    <li class="group relative">
                        <a href="{{ route('shop') }}"
                            class="flex items-center gap-1 py-4 text-[0.8rem] font-bold uppercase tracking-widest transition-colors hover:text-[var(--me-accent)] {{ request()->routeIs('shop', 'products.show', 'shop.category', 'shop.brand', 'shop.tag') ? 'text-[var(--me-accent)]' : 'text-gray-800' }}">
                            {{ __('Shop') }}
                            @if ($headerTopCategories->isNotEmpty() || $headerBrands->isNotEmpty())
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg>
                            @endif
                        </a>
                        @if ($headerTopCategories->isNotEmpty() || $headerBrands->isNotEmpty())
                            <div class="invisible absolute left-0 top-full z-50 w-64 translate-y-2 rounded-xl border border-gray-100 bg-white p-2 opacity-0 shadow-xl transition-all duration-300 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
                                <div class="max-h-[min(26rem,65vh)] overflow-y-auto overscroll-contain">
                                    @foreach ($headerTopCategories as $category)
                                        @include('theme-modern_ecommerce::partials._header-category-item', [
                                            'category' => $category,
                                            'childrenByParent' => $featuredChildrenByParent,
                                            'depth' => 0,
                                        ])
                                    @endforeach

                                    @if ($headerBrands->isNotEmpty())
                                        <p class="{{ $headerTopCategories->isNotEmpty() ? 'mt-2 border-t border-gray-100 pt-3' : 'pt-1' }} px-3 pb-1 text-[0.6rem] font-black uppercase tracking-[0.25em] text-gray-400">{{ __('Brands') }}</p>
                                        @foreach ($headerBrands as $brand)
                                            <a href="{{ route('shop', ['brand' => $brand->slug]) }}"
                                                class="block truncate rounded-lg px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-gray-50 hover:text-[var(--me-accent)]">{{ $brand->name }}</a>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        @endif
                    </li>
                @endif

                @foreach ($menuItems as $menuItem)
                    <li>
                        <a href="{{ url($menuItem->url) }}"
                            class="{{ $navLink }} {{ url($menuItem->url) === $currentUrl ? 'text-[var(--me-accent)]' : 'text-gray-800' }}">
                            {{ $menuItem->label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Actions --}}
        <div class="flex shrink-0 items-center gap-0.5">
            @if ($productsEnabled)
                <button type="button" @click="search = ! search; if (search) $nextTick(() => $refs.searchPanel.querySelector('input')?.focus())"
                    aria-label="{{ __('Search') }}" :aria-expanded="search"
                    class="cursor-pointer rounded-full p-2.5 text-gray-800 transition hover:scale-110 hover:text-[var(--me-accent)]">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </button>
            @endif

            {{-- Kept in editing mode even when blank, or a cleared number could never be typed back. --}}
            @if ($contactPhone || $editing)
                <a href="tel:{{ $contactPhone }}"
                    class="hidden items-center gap-1.5 px-2 text-sm font-bold text-gray-800 transition hover:text-[var(--me-accent)] xl:flex"
                    aria-label="{{ __('Call us') }}" title="{{ $contactPhone }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                    </svg>
                    <span class="whitespace-nowrap" {!! \App\Support\SiteEditor::attr('contact_phone') !!}>{{ $contactPhone ?: __('Add a phone number') }}</span>
                </a>
            @endif

            @if ($languageSwitcherEnabled && $languages->count() > 1)
                <details class="group relative">
                    <summary
                        class="flex cursor-pointer list-none items-center gap-1 rounded-full px-2.5 py-2 text-gray-800 transition hover:text-[var(--me-accent)] [&::-webkit-details-marker]:hidden"
                        aria-label="{{ __('Change language') }}">
                        <span class="text-xs font-black uppercase tracking-widest">{{ $currentLocale }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                        </svg>
                    </summary>
                    <div class="absolute right-0 top-full z-50 mt-2 w-44 rounded-xl border border-gray-100 bg-white py-1.5 shadow-xl">
                        @foreach ($languages as $language)
                            <a href="{{ request()->fullUrlWithQuery(['lang' => $language->code]) }}"
                                class="flex items-center gap-2 px-3.5 py-2 text-sm font-bold transition-colors {{ $language->code === $currentLocale ? 'text-[var(--me-accent)]' : 'text-zinc-700 hover:bg-gray-50 hover:text-[var(--me-accent)]' }}">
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

            @if ($productsEnabled)
                <div class="me-cart-link">
                    <livewire:frontend.wishlist-count :key="'wishlist-count'" />
                </div>
            @endif

            <div class="relative">
                <button type="button" @click="account = ! account" aria-label="{{ __('Account') }}" :aria-expanded="account"
                    class="cursor-pointer rounded-full p-2.5 text-gray-800 transition hover:scale-110 hover:text-[var(--me-accent)]">
                    @auth
                        @if (auth()->user()->photo_url)
                            <img decoding="async" src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}" class="h-5 w-5 rounded-full object-cover ring-2 ring-[var(--me-accent)]">
                        @else
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        @endif
                    @else
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    @endauth
                </button>

                <div x-cloak x-show="account" @click.outside="account = false" x-transition
                    class="absolute right-0 top-full z-50 mt-3 w-72 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">
                    @auth
                        <div class="p-5">
                            <div class="mb-4 flex items-center gap-3">
                                @if (auth()->user()->photo_url)
                                    <img decoding="async" src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}" class="h-11 w-11 rounded-full object-cover">
                                @else
                                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gray-900 text-lg font-black uppercase text-white">{{ auth()->user()->initials() }}</span>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-[0.6rem] font-black uppercase tracking-widest text-gray-400">{{ __('Welcome back') }},</p>
                                    <p class="truncate text-base font-black text-gray-900">{{ auth()->user()->name }}</p>
                                </div>
                            </div>
                            <ul class="m-0 flex list-none flex-col gap-1 p-0">
                                @foreach ($accountLinks as $link)
                                    <li><a href="{{ route($link['route']) }}" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-gray-700 transition hover:bg-gray-50">{{ $link['label'] }}</a></li>
                                @endforeach
                            </ul>
                            <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-gray-100 pt-2">
                                @csrf
                                <button type="submit" class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-bold text-red-600 transition hover:bg-red-50">{{ __('Log out') }}</button>
                            </form>
                        </div>
                    @else
                        <div class="p-5">
                            <h3 class="mb-4 text-lg font-black tracking-tight text-gray-900">{{ __('Sign in') }}</h3>
                            <p class="mb-4 text-xs font-medium leading-relaxed text-gray-500">{{ __('Access your account, orders and saved items.') }}</p>
                            <a href="{{ route('login') }}" class="block w-full rounded-xl bg-[var(--me-accent)] px-4 py-3 text-center text-xs font-bold uppercase tracking-widest text-white transition hover:opacity-90">{{ __('Sign in') }}</a>
                            <a href="{{ route('register') }}" class="mt-2 block w-full rounded-xl bg-gray-50 px-4 py-3 text-center text-xs font-bold uppercase tracking-widest text-gray-800 transition hover:bg-gray-100">{{ __('Create account') }}</a>
                        </div>
                    @endauth
                </div>
            </div>

            @if ($ordersEnabled)
                <div class="me-cart-link">
                    <livewire:frontend.cart-count :key="'header-cart-count'" />
                </div>
            @endif

            <button type="button" class="cursor-pointer rounded-full p-2.5 text-gray-800 md:hidden" aria-label="{{ __('Menu') }}" :aria-expanded="open" @click="open = ! open">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
            </button>
        </div>
    </div>

    {{-- Search panel: the live product search, the same component the classic theme's header uses. --}}
    @if ($productsEnabled)
        <div x-cloak x-show="search" x-transition x-ref="searchPanel" class="border-t border-gray-100 bg-white">
            <div class="mx-auto max-w-[1400px] px-4 py-4 sm:px-8">
                <livewire:frontend.header-search :on-dark="false" :key="'header-search'" />
            </div>
        </div>
    @endif

    {{-- Mobile nav --}}
    <nav x-cloak x-show="open" x-transition class="max-h-[80vh] overflow-y-auto border-t border-gray-100 bg-white px-4 py-3 md:hidden" aria-label="{{ __('Menu') }}">
        @if ($hasLiveFlashDeal)
            <a href="{{ route('flash-deals') }}" class="{{ $mobileLink }} !text-sale">⚡ {{ __('Flash Deals') }}</a>
        @endif
        @if ($productsEnabled)
            <a href="{{ route('shop') }}" class="{{ $mobileLink }}">{{ __('Shop') }}</a>
        @endif
        @foreach ($menuItems as $menuItem)
            <a href="{{ url($menuItem->url) }}" class="{{ $mobileLink }}">{{ $menuItem->label }}</a>
        @endforeach

        @foreach ($headerTopCategories as $category)
            @php $categoryChildren = $featuredChildrenByParent->get($category->id, collect()); @endphp
            @if ($categoryChildren->isEmpty())
                <a href="{{ route('shop', ['category' => $category->slug]) }}" class="{{ $mobileLink }} !normal-case !tracking-normal !font-semibold">{{ $category->name }}</a>
            @else
                <div x-data="{ expanded: false }">
                    <div class="flex items-center">
                        <a href="{{ route('shop', ['category' => $category->slug]) }}" class="{{ $mobileLink }} min-w-0 flex-1 truncate !normal-case !tracking-normal !font-semibold">{{ $category->name }}</a>
                        <button type="button" @click="expanded = ! expanded" :aria-expanded="expanded"
                            aria-label="{{ __('Show :name subcategories', ['name' => $category->name]) }}"
                            class="me-2 flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-gray-50 hover:text-[var(--me-accent)]">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform duration-200" :class="expanded && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" /></svg>
                        </button>
                    </div>
                    <div x-show="expanded" x-collapse x-cloak class="pb-2">
                        @foreach ($categoryChildren as $child)
                            @include('theme-modern_ecommerce::partials._header-category-item', [
                                'category' => $child,
                                'childrenByParent' => $featuredChildrenByParent,
                                'depth' => 0,
                            ])
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
        @foreach ($headerBrands as $brand)
            <a href="{{ route('shop', ['brand' => $brand->slug]) }}" class="{{ $mobileLink }} !normal-case !tracking-normal !font-semibold">{{ $brand->name }}</a>
        @endforeach

        @if ($productsEnabled)
            <a href="{{ route('favorites') }}" class="{{ $mobileLink }}">{{ __('My favorites') }}</a>
        @endif
        @if ($ordersEnabled)
            <a href="{{ route('cart') }}" class="{{ $mobileLink }}">{{ __('My cart') }}</a>
        @endif

        @auth
            <p class="px-3 pb-1 pt-3 text-[0.65rem] font-black uppercase tracking-[0.25em] text-gray-400">{{ __('My account') }}</p>
            @foreach ($accountLinks as $link)
                <a href="{{ route($link['route']) }}" class="{{ $mobileLink }} !normal-case !tracking-normal !font-semibold">{{ $link['label'] }}</a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="w-full cursor-pointer rounded-lg bg-red-50 px-3 py-2.5 text-center text-sm font-bold uppercase tracking-widest text-red-600 transition hover:bg-red-100">{{ __('Log out') }}</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="mt-2 block rounded-lg bg-[var(--me-accent)] px-3 py-2.5 text-center text-sm font-bold uppercase tracking-widest text-white">{{ __('Sign in') }}</a>
        @endauth
    </nav>
</header>
