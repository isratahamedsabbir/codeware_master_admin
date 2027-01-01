{{--
    The Split Login frame: layouts::auth renders this instead of its own card
    while this theme is live, so the admin, dealer and delivery login screens
    (and the steps after them) wear this design with their own forms unchanged.
--}}
@php
    $siteName = \App\Models\Setting::get('site_name') ?: config('app.name');
    $siteIcon = \App\Models\Setting::get('site_icon');
    // The site editor's "Logo icon" and "Site name" switches.
    $showLogo = $siteIcon && \App\Support\SiteEditor::toggleOn('split', 'logo');
    $showName = \App\Support\SiteEditor::toggleOn('split', 'brand_text');
    $formRight = \App\Support\SiteEditor::toggleOn('split', 'form_right');
    // The owner's picture for the side panel; it covers the panel in place of the artwork.
    $art = str_replace(["'", '"', '(', ')', '\\'], ['%27', '%22', '%28', '%29', '%5C'],
        (string) \App\Support\ThemeSettings::text('split', 'theme_split_art_image'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}" class="dark">
<head>
    @include('partials._head')
    @if ($passkeys ?? false)
        @vite('resources/js/passkeys.js')
    @endif
    @if (($noindex ?? true) !== false)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if (filled($description ?? null))
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($seoMeta ?? false)
        @include('partials._seo-meta')
    @endif
    <style>
        body.split-auth { background: #030617; }
        .split-form input:not([type=checkbox]):not([type=hidden]) {
            background: #0f172a; border: 1px solid #334155; color: #fff; padding-top: .6rem; padding-bottom: .6rem;
        }
        .split-form input::placeholder { color: #94a3b8; }
        .split-form button[type=submit], .split-button {
            display: block; width: 100%; border-radius: .5rem; padding: .65rem 1rem; text-align: center;
            font-size: .875rem; font-weight: 600; color: #fff; background: #00d3b8; transition: opacity .15s;
        }
        .split-form button[type=submit]:hover, .split-button:hover { opacity: .88; background: #00d3b8; }
        .split-button-outline, .split-button-outline:hover { background: transparent; border: 1px solid #334155; }
        .split-button-outline:hover { background: #0f172a; }
    </style>
    @if ($customCode ?? false)
        @include('partials._custom-code-head')
    @endif
</head>
<body class="split-auth min-h-screen antialiased">
    @include('partials._custom-code-body-open')

    <div class="grid min-h-screen lg:grid-cols-2">
        <main class="flex flex-col items-center justify-center px-6 py-10 {{ $formRight ? 'lg:order-last' : '' }}">
            <div class="split-form w-full max-w-sm">
                <a href="{{ url('/') }}" class="mb-12 flex items-center gap-3">
                    @if ($showLogo)
                        <img src="{{ versioned_asset($siteIcon) }}" alt="{{ $siteName }}" class="h-10 w-auto">
                    @endif
                    <span class="text-2xl font-extrabold text-white {{ $showName ? '' : 'sr-only' }}">{{ $siteName }}</span>
                </a>

                @if (request()->routeIs('*.login'))
                    <h1 class="text-2xl font-bold text-white">{{ __('Welcome back') }}</h1>
                    <p class="mt-3 mb-8 text-sm text-slate-400">{{ __('Sign in to continue to your :name account.', ['name' => $siteName]) }}</p>
                @endif

                {{ $slot }}
            </div>

            <p class="mt-10 text-xs text-slate-500">
                &copy; {{ date('Y') }} {{ \App\Models\Setting::get('copyright_name', 'Codeware Limited') }}. All rights reserved.
            </p>
        </main>

        <aside class="relative hidden items-center justify-center bg-[#0f172a] bg-cover bg-center p-12 lg:flex"
            @if ($art !== '') style="background-image: url('{{ $art }}')" @endif
            {!! \App\Support\SiteEditor::image('theme_split_art_image') !!}>
            @if ($art === '')
                <img src="/themes/split/img/illustration.svg" alt="" class="w-full max-w-md">
            @endif
        </aside>
    </div>

    @include('partials._auth-loader-overlay')

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" crossorigin="anonymous"
        referrerpolicy="no-referrer"></script>
    <div x-data x-on:notify.window="toastr[$event.detail.type || 'success']($event.detail.message)"></div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            @if (session('error'))
                toastr.error(@js(session('error')));
            @endif
        });
    </script>

    @fluxScripts
    @if ($customCode ?? false)
        @include('partials._custom-code-body')
    @endif
</body>
</html>
