<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    {{-- An error page must never be indexed, so partials._seo-meta is deliberately absent. --}}
    @include('partials._seo-meta-error')
    @include('partials._custom-code-head')
    @include('theme-video::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-900 antialiased">
@include('partials._custom-code-body-open')

@include('theme-video::partials._header')

<main class="mx-auto max-w-3xl px-4 py-24 text-center sm:px-6">
    <p class="text-7xl font-black" style="color: var(--vd-accent)">404</p>
    <h1 class="mt-4 text-2xl font-bold">{{ __('This video could not be found') }}</h1>
    <p class="mt-3 text-zinc-600">{{ __('The page you requested may have been moved, renamed, or removed.') }}</p>
    <a href="{{ url('/') }}" class="mt-8 inline-block rounded-full px-6 py-2.5 text-sm font-semibold text-white" style="background: var(--vd-accent)">{{ __('Back to home') }}</a>
</main>

@include('theme-video::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
