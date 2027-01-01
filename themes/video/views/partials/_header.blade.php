{{-- Video header: logo, search (posts feed ?search=) and the admin link. Sticky, on every page, 404 included. --}}
@php
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    $siteIcon = \App\Models\Setting::get('site_icon');
    $blogOn = \App\Support\Features::enabled('blog');
@endphp

<header class="sticky top-0 z-40 border-b border-zinc-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-14 max-w-[1800px] items-center gap-4 px-4 sm:px-6">
        <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-2" aria-label="{{ $siteName }}">
            @if ($siteIcon && \App\Support\SiteEditor::toggleOn('video', 'logo'))
                <img decoding="async" src="{{ versioned_asset($siteIcon) }}" alt="" class="h-7 w-auto">
            @elseif (! $siteIcon)
                <span class="flex h-6 w-8 items-center justify-center rounded-md text-white" style="background: var(--vd-accent)">
                    <svg viewBox="0 0 24 24" class="h-3.5 w-3.5 fill-current" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                </span>
            @endif
            @if (\App\Support\SiteEditor::toggleOn('video', 'brand_text'))
                <span class="hidden text-lg font-bold tracking-tight text-zinc-900 sm:block">{{ $siteName }}</span>
            @endif
        </a>

        @if ($blogOn)
            <form action="{{ route('blog') }}" method="get" role="search" class="mx-auto flex w-full max-w-xl min-w-0">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search videos') }}" aria-label="{{ __('Search videos') }}"
                    class="h-10 w-full rounded-l-full border border-zinc-300 px-4 text-sm focus:border-blue-500 focus:outline-none">
                <button type="submit" class="h-10 rounded-r-full border border-l-0 border-zinc-300 bg-zinc-100 px-5 text-zinc-600 hover:bg-zinc-200" aria-label="{{ __('Search') }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-current" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </button>
            </form>
        @endif

        <div class="ml-auto flex shrink-0 items-center gap-2 sm:gap-3">
            @include('frontend.partials._language-switcher')
            @auth
                @can('access-admin')
                    <a href="{{ config('app.admin_url') }}" class="hidden text-xs font-semibold text-zinc-500 hover:text-zinc-900 lg:block">{{ __('Admin Dashboard') }}</a>
                @endcan
                <a href="{{ route('studio.upload') }}" class="flex items-center gap-1.5 rounded-full bg-zinc-100 px-3 py-2 text-sm font-semibold hover:bg-zinc-200" title="{{ __('Upload video') }}">
                    <span aria-hidden="true" class="text-lg leading-none">+</span><span class="hidden sm:inline">{{ __('Upload') }}</span>
                </a>
                <a href="{{ route('studio') }}" title="{{ __('My videos') }}" aria-label="{{ __('My videos') }}"
                    class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold text-white" style="background: var(--vd-accent)">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) auth()->user()->name, 0, 1)) }}</a>
            @else
                <a href="{{ route('login') }}" class="rounded-full border border-zinc-300 px-4 py-2 text-sm font-semibold hover:bg-zinc-100">{{ __('Sign in') }}</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="hidden rounded-full px-4 py-2 text-sm font-semibold text-white sm:block" style="background: var(--vd-accent)">{{ __('Sign up') }}</a>
                @endif
            @endauth
        </div>
    </div>
</header>
