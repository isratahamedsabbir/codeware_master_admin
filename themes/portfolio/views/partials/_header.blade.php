{{--
    Portfolio theme header — the single-page nav, owned by index.blade.php, the
    one page this theme ships.

    Expects $siteName and $siteIcon from the including view. The nav itself is
    resolved here from the portfolio-specific menu (see ThemesPortfolioDatabaseSeedersMenuSeeder)
    rather than the shared "frontend" menu the ecommerce theme uses: the
    portfolio is one page, so its items are section anchors ("#projects",
    "#skills", ...) that only mean anything on that page, and keeping them in
    their own menu means switching themes never reshuffles either one.

    A bare "#fragment" is anchored to the site root rather than left as-is:
    url('#skills') returns the fragment unchanged, so a relative href would
    resolve against whatever page it was rendered on. Prefixing the root keeps
    the link landing on the one-pager's section.
--}}
@php
    $currentUrl = url()->current();
    $portfolioMenu = \Themes\Portfolio\Support\PortfolioProfile::menuItems()
        ->map(function ($item) use ($currentUrl) {
            $url = (string) $item->url;
            $isAnchor = str_starts_with($url, '#');

            return [
                'label' => $item->label,
                'href' => $isAnchor ? url('/').$url : url($url),
                'section' => $isAnchor ? substr($url, 1) : null,
                'is_active' => ! $isAnchor && url($url) === $currentUrl,
            ];
        })
        ->values();

    // Case studies come from Admin → Portfolio, not the menu table: when there are
    // some and the menu has no item for them yet, the pill gets one right after Works.
    $latestProjects = \Themes\Portfolio\Support\PortfolioProfile::projects()->take(3);
    $latestStudies = \Themes\Portfolio\Support\PortfolioProfile::caseStudies()->take(3);

    if ($latestStudies->isNotEmpty() && ! $portfolioMenu->contains('section', 'case-studies')) {
        $at = $portfolioMenu->search(fn ($i) => $i['section'] === 'projects');
        $portfolioMenu->splice($at === false ? $portfolioMenu->count() : $at + 1, 0, [[
            'label' => __('Case Studies'),
            'href' => url('/').'#case-studies',
            'section' => 'case-studies',
            'is_active' => false,
        ]]);
    }

    // One small stroke icon per section; anything else gets a dot.
    $pillIcons = [
        'home' => 'M3 10.5 12 3l9 7.5M5 9.5V20h14V9.5M10 20v-6h4v6',
        'services' => 'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5Z',
        'projects' => 'M3 8h18v11H3zM8 8V5h8v3M3 13h18',
        'case-studies' => 'M4 5h7a1 1 0 0 1 1 1v13a2 2 0 0 0-2-2H4zM20 5h-7a1 1 0 0 0-1 1v13a2 2 0 0 1 2-2h6z',
        'experience' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0',
        'technology' => 'm12 3 9 5-9 5-9-5 9-5ZM3 13l9 5 9-5M3 17.5l9 5 9-5',
        'testimonials' => 'M4 5h16v11H9l-5 4zM8 9h8M8 12h5',
        'contact' => 'M3 6h18v12H3zM3 7l9 6 9-6',
        'writing' => 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4',
    ];
    $pillIcon = fn (?string $section) => $pillIcons[$section ?? 'home'] ?? 'M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z';
@endphp

<header x-data="{ open: false }" x-on:keydown.escape.window="open = false"
    class="pf-header fixed inset-x-0 top-0 z-20 bg-(--pf-bg)/70 backdrop-blur-xl">
    {{-- Reading progress. Driven by script.js off the page's scroll depth; a
         transform on a 2px bar, so it never triggers layout. --}}
    <div data-pf-scroll-progress class="pf-scroll-progress" aria-hidden="true"></div>

    <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-3.5">
        <a href="{{ url('/') }}" class="pf-heading flex items-center gap-2.5">
            @if ($siteIcon && \App\Support\SiteEditor::toggleOn('portfolio', 'logo'))
                <img decoding="async" src="{{ versioned_asset($siteIcon) }}" alt="{{ $siteName }}" class="h-7 w-auto">
            @endif
            {{-- Switched off in the site editor: the name stays for screen readers. --}}
            <span class="text-base font-bold tracking-tight {{ \App\Support\SiteEditor::toggleOn('portfolio', 'brand_text') ? '' : 'sr-only' }}">{{ $siteName }}</span>
        </a>

        @if ($portfolioMenu->isNotEmpty())
            {{-- Shown/hidden by style.css (.pf-nav-desktop), not a Tailwind md:/lg:
                 utility: this theme's unlayered stylesheet outranks Tailwind's
                 layered utilities, which is how the hamburger used to leak onto
                 desktop. --}}
            <nav class="pf-nav-desktop pf-pill" aria-label="{{ __('Primary') }}">
                @foreach ($portfolioMenu as $item)
                    @php
                        $drop = match ($item['section']) {
                            'projects' => $latestProjects->map(fn ($p) => ['title' => $p['title']])->all(),
                            'case-studies' => $latestStudies->map(fn ($c) => ['title' => (string) $c->title])->all(),
                            default => [],
                        };
                        $viewAll = $item['section'] === 'projects' ? __('View all work') : __('View all case studies');
                    @endphp
                    @if ($drop)
                        <div class="pf-pill-item" x-data="{ o: false }" x-on:mouseenter="o = true" x-on:mouseleave="o = false" x-on:keydown.escape="o = false" x-on:click.outside="o = false">
                            <a href="{{ $item['href'] }}" @if ($item['section']) data-pf-nav-link="{{ $item['section'] }}" @endif
                                x-on:focus="o = true" aria-haspopup="true" x-bind:aria-expanded="o ? 'true' : 'false'"
                                title="{{ $item['label'] }}" class="pf-nav-link pf-pill-link {{ $item['is_active'] ? 'is-active' : '' }}">
                                <svg class="pf-pill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $pillIcon($item['section']) }}" /></svg>
                                <span>{{ $item['label'] }}</span>
                                <svg class="pf-pill-caret" x-bind:class="o ? 'is-open' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                            </a>
                            <div class="pf-pill-menu" x-cloak x-show="o" x-transition.opacity.duration.150ms>
                                @foreach ($drop as $entry)
                                    <a href="{{ $item['href'] }}" class="pf-pill-menu-link" x-on:click="o = false">
                                        <svg class="pf-pill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $pillIcon($item['section']) }}" /></svg>
                                        <span>{{ $entry['title'] }}</span>
                                    </a>
                                @endforeach
                                <a href="{{ $item['href'] }}" class="pf-pill-menu-all" x-on:click="o = false">
                                    <span>{{ $viewAll }}</span>
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                                </a>
                            </div>
                        </div>
                    @else
                        <a href="{{ $item['href'] }}" @if ($item['section']) data-pf-nav-link="{{ $item['section'] }}" @endif
                            title="{{ $item['label'] }}" class="pf-nav-link pf-pill-link {{ $item['is_active'] ? 'is-active' : '' }}">
                            <svg class="pf-pill-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $pillIcon($item['section']) }}" /></svg>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        @endif

        <div class="flex shrink-0 items-center gap-2">
            @php $languages = \App\Support\Locale::active(); @endphp
            @if ($languages->count() > 1 && (bool) \App\Models\Setting::get('language_switcher_enabled', true))
                <div class="pf-lang-pill pf-mono text-[11px] font-semibold uppercase">
                    @foreach ($languages as $language)
                        <a href="{{ request()->fullUrlWithQuery(['lang' => $language->code]) }}" title="{{ $language->native_name ?: $language->name }}" class="{{ app()->getLocale() === $language->code ? 'is-active' : '' }}">{{ $language->code }}</a>
                    @endforeach
                </div>
            @endif

            <button type="button" data-pf-theme-toggle aria-label="{{ __('Toggle light / dark theme') }}" class="pf-icon-button">
                <svg class="pf-icon-sun h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="4" />
                    <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
                </svg>
                <svg class="pf-icon-moon h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" />
                </svg>
            </button>

            @if ($portfolioMenu->isNotEmpty())
                <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open ? 'true' : 'false'"
                    aria-controls="pf-mobile-nav" aria-label="{{ __('Menu') }}" class="pf-icon-button pf-menu-toggle">
                    <svg x-show="! open" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="6" x2="21" y2="6" />
                        <line x1="3" y1="12" x2="21" y2="12" />
                        <line x1="3" y1="18" x2="21" y2="18" />
                    </svg>
                    <svg x-cloak x-show="open" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="6" y1="6" x2="18" y2="18" />
                        <line x1="18" y1="6" x2="6" y2="18" />
                    </svg>
                </button>
            @endif
        </div>
    </div>

    {{-- The same nav, stacked — the inline one above is desktop-only, and on a
         single-page layout a phone needs it to reach any section but the first. --}}
    @if ($portfolioMenu->isNotEmpty())
        <nav id="pf-mobile-nav" x-show="open" x-cloak x-on:click="open = false"
            x-transition.opacity.duration.150ms
            class="pf-mobile-nav border-t border-(--pf-border)">
            @foreach ($portfolioMenu as $item)
                <a href="{{ $item['href'] }}" @if ($item['section']) data-pf-nav-link="{{ $item['section'] }}" @endif
                    class="pf-mobile-nav-link {{ $item['is_active'] ? 'is-active' : '' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    @endif
</header>

{{-- Floats in the bottom corner, above the chat button. --}}
<a href="{{ url('/') }}#contact" class="pf-cta-desktop pf-btn-solid px-4 py-2 text-[13px] shadow-lg"
    style="position: fixed; right: 1.25rem; bottom: 6rem; z-index: 30">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 15c-1.5 1.2-2 4-2 4s2.8-.5 4-2M9 15l-3-3c1-3 4-6.5 9-8 2.5-.7 5-.5 5-.5s.2 2.5-.5 5c-1.5 5-5 8-8 9ZM15 9h.01" /></svg>
    {{ __('Start a project') }}
</a>
