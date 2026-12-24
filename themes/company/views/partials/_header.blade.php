{{--
    Company header: logo, section anchors (only for sections that exist) and a
    call-to-action. Sticky, on every page. $nav (label => href) may be passed by
    the home page; other pages get the plain Home / News links.
--}}
@php
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    $siteIcon = \App\Models\Setting::get('site_icon');
    $onHome = request()->routeIs('home');
    $base = $onHome ? '' : url('/');
    $links = collect($nav ?? [])->mapWithKeys(fn ($href, $label) => [$label => $base.$href]);

    if (\App\Support\Features::enabled('blog')) {
        $links->put(__('News'), route('blog'));
    }
@endphp

<header class="sticky top-0 z-40 border-b border-zinc-200 bg-white/90 backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4 sm:px-6">
        <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-2.5" aria-label="{{ $siteName }}">
            @if ($siteIcon && \App\Support\SiteEditor::toggleOn('company', 'logo'))
                <img decoding="async" src="{{ $siteIcon }}" alt="" class="h-8 w-auto">
            @endif
            @if (\App\Support\SiteEditor::toggleOn('company', 'brand_text'))
                <span class="text-lg font-bold tracking-tight text-zinc-900">{{ $siteName }}</span>
            @endif
        </a>

        <nav aria-label="{{ __('Main') }}" class="ml-auto hidden items-center gap-7 md:flex">
            @foreach ($links as $label => $href)
                <a href="{{ $href }}" class="text-sm font-medium text-zinc-600 hover:text-zinc-900">{{ $label }}</a>
            @endforeach
            <a href="{{ $base }}#contact" class="rounded-full px-5 py-2 text-sm font-semibold text-white" style="background: var(--co-accent)">{{ __('Contact us') }}</a>
        </nav>

        <button type="button" class="ml-auto p-2 text-zinc-700 md:hidden" x-on:click="open = ! open" :aria-expanded="open" aria-label="{{ __('Menu') }}">
            <svg viewBox="0 0 24 24" class="h-6 w-6 fill-none stroke-current" stroke-width="2"><path x-show="! open" d="M4 7h16M4 12h16M4 17h16"/><path x-show="open" x-cloak d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <nav x-show="open" x-cloak class="border-t border-zinc-100 bg-white px-4 py-3 md:hidden" aria-label="{{ __('Main') }}">
        @foreach ($links as $label => $href)
            <a href="{{ $href }}" x-on:click="open = false" class="block py-2 text-sm font-medium text-zinc-700">{{ $label }}</a>
        @endforeach
        <a href="{{ $base }}#contact" x-on:click="open = false" class="mt-2 block rounded-full px-5 py-2.5 text-center text-sm font-semibold text-white" style="background: var(--co-accent)">{{ __('Contact us') }}</a>
    </nav>
</header>
