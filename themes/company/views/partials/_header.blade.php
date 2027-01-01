{{--
    Company header: a floating dark pill with the logo, section links (only for
    sections that exist), Products / Services dropdowns and a call to action. Sits
    over the page on every template, so pages start with their own top padding.
--}}
@php
    use Themes\Company\Support\CompanyProfile as Profile;

    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    $siteIcon = \App\Models\Setting::get('site_icon');
    $base = request()->routeIs('home') ? '' : url('/');

    // $nav (label => anchor) comes from the home page, which knows its sections.
    $links = collect($nav ?? [])->map(fn ($href) => $base.$href);

    $productMenu = Profile::products();
    $serviceMenu = Profile::serviceGroups();

    if ($base !== '') {
        $links = collect([
            __('Products') => $productMenu->isNotEmpty() ? $base.'#products' : null,
            __('Services') => $serviceMenu->isNotEmpty() ? $base.'#services' : null,
        ])->filter();

        if (\App\Support\Features::enabled('portfolio')) {
            $links->put(__('Work'), route('portfolio.projects'))->put(__('Case studies'), route('portfolio.case-studies'));
        }
    }

    if (\App\Support\Features::enabled('blog')) {
        $links->put(__('News'), route('blog'));
    }

    $ctaText = \App\Support\SiteEditor::text('company', 'header_cta', __('Contact us'));
@endphp

<header class="co-header px-3" x-data="{ open: false }" x-on:keydown.escape="open = false">
    <div class="co-bar mx-auto flex h-14 max-w-[64rem] items-center gap-5 rounded-full pl-5 pr-1.5 text-white">
        <a href="{{ url('/') }}" class="flex min-w-0 shrink-0 items-center gap-2.5" aria-label="{{ $siteName }}">
            @if ($siteIcon && \App\Support\SiteEditor::toggleOn('company', 'logo'))
                <img decoding="async" src="{{ versioned_asset($siteIcon) }}" alt="" class="h-8 w-auto max-w-36 object-contain">
            @endif
            @if (\App\Support\SiteEditor::toggleOn('company', 'brand_text'))
                <span class="max-w-40 truncate text-lg font-extrabold tracking-tight">{{ $siteName }}</span>
            @endif
        </a>

        <nav aria-label="{{ __('Main') }}" class="mx-auto hidden items-center gap-1 lg:flex">
            @foreach ($links as $label => $href)
                @php $drop = match ($label) { __('Products') => $productMenu, __('Services') => $serviceMenu, default => collect() }; @endphp
                <div class="relative {{ $drop->isNotEmpty() ? 'co-has-drop' : '' }}">
                    <a href="{{ $href }}" class="flex items-center gap-1.5 rounded-full px-3 py-4 text-[13px] font-semibold text-white/90 hover:text-white">
                        {{ $label }}
                        @if ($drop->isNotEmpty())
                            <svg viewBox="0 0 24 24" class="size-3.5 fill-none stroke-current transition" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        @endif
                    </a>
                    @if ($drop->isNotEmpty() && $label === __('Products'))
                        <div class="co-drop absolute left-1/2 top-full -ml-72 w-[36rem] pt-2">
                            <div class="grid grid-cols-2 gap-1 rounded-2xl bg-white p-3 text-zinc-900 shadow-2xl">
                                @foreach ($drop as $item)
                                    <a href="{{ filled($item['url'] ?? '') ? $item['url'] : $href }}" class="rounded-xl px-3 py-2.5 hover:bg-zinc-50">
                                        <span class="block text-sm font-semibold">{{ $item['name'] }}</span>
                                        @if (filled($item['tagline'] ?? ''))<span class="mt-0.5 block text-xs text-zinc-500">{{ $item['tagline'] }}</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @elseif ($drop->isNotEmpty())
                        <div class="co-drop absolute left-1/2 top-full -ml-80 w-[40rem] pt-2">
                            <div class="grid gap-4 rounded-2xl bg-white p-5 text-zinc-900 shadow-2xl" style="grid-template-columns: repeat({{ min($drop->count(), 3) }}, minmax(0, 1fr))">
                                @foreach ($drop as $group)
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--co-accent-ink)">{{ $group['title'] }}</p>
                                        @foreach ($group['items'] as $item)
                                            <a href="{{ $item['url'] ?: $href }}" class="mt-1 block rounded-lg py-1.5 text-sm font-medium text-zinc-700 hover:text-zinc-950">{{ $item['label'] }}</a>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </nav>

        <div class="ml-auto lg:ml-0">@include('frontend.partials._language-switcher')</div>

        <a href="{{ $base }}#contact" class="co-btn co-btn-main hidden py-2.5! text-[13px]! sm:inline-flex">{{ $ctaText }} @include('theme-company::partials._arrow')</a>

        <button type="button" class="flex size-11 items-center justify-center rounded-full hover:bg-white/10 lg:hidden" x-on:click="open = ! open" :aria-expanded="open" aria-label="{{ __('Menu') }}">
            <svg viewBox="0 0 24 24" class="size-6 fill-none stroke-current" stroke-width="2" aria-hidden="true"><path x-show="! open" d="M4 7h16M4 12h16M4 17h16"/><path x-show="open" x-cloak d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <nav x-show="open" x-cloak class="mx-auto mt-2 max-h-[75vh] max-w-[64rem] overflow-y-auto rounded-3xl bg-white p-4 shadow-2xl lg:hidden" aria-label="{{ __('Main') }}">
        @foreach ($links as $label => $href)
            <a href="{{ $href }}" x-on:click="open = false" class="block border-b border-zinc-100 px-2 py-3 text-[15px] font-semibold text-zinc-900">{{ $label }}</a>
        @endforeach
        <a href="{{ $base }}#contact" x-on:click="open = false" class="co-btn co-btn-main mt-4 w-full">{{ $ctaText }} @include('theme-company::partials._arrow')</a>
    </nav>
</header>
