<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    {{-- An error page must never be indexed, so partials._seo-meta is deliberately absent. --}}
    @include('partials._seo-meta-error')
    @include('partials._custom-code-head')
    @include('theme-company::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-800 antialiased">
@include('partials._custom-code-body-open')

@include('theme-company::partials._header')

<main class="mx-auto max-w-3xl px-4 py-24 text-center sm:px-6">
    <p class="text-7xl font-black" style="color: var(--co-accent)">404</p>
    <h1 class="mt-4 text-2xl font-bold text-zinc-900">{{ __('Page not found') }}</h1>
    <p class="mt-3 text-zinc-600">{{ __('The page you requested may have been moved, renamed, or removed.') }}</p>
    <a href="{{ url('/') }}" class="mt-8 inline-block rounded-full px-6 py-2.5 text-sm font-semibold text-white" style="background: var(--co-accent)">{{ __('Back to home') }}</a>
</main>

@include('theme-company::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
