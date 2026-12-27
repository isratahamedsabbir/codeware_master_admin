<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
    @include('theme-news::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-800 antialiased">
@include('partials._custom-code-body-open')

@include('theme-news::partials._header')

@php
    ['lead' => $lead, 'secondary' => $secondary, 'latest' => $latest, 'sections' => $sections] = \Themes\News\Support\NewsFeed::front();
@endphp

<main class="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
    @if ($lead)
        @include('theme-news::partials._home-lead')

        @include('theme-news::partials._home-latest')

        @include('theme-news::partials._home-category-sections')
    @else
        @include('theme-news::partials._home-empty')
    @endif
</main>

@include('theme-news::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
