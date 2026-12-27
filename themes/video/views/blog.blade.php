<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
    @include('theme-video::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-900 antialiased">
@include('partials._custom-code-body-open')

@include('theme-video::partials._header')

@php
    $chips = $categories;
    $term = trim((string) request()->query('search', ''));
@endphp

<main class="mx-auto max-w-[1800px] px-4 sm:px-6">
    @include('theme-video::partials._chips')

    @if ($term !== '')
        <h1 class="mt-3 text-lg font-semibold">{{ __('Results for “:term”', ['term' => $term]) }}</h1>
    @endif

    @if ($posts->isNotEmpty())
        <div class="mt-3 grid gap-x-4 gap-y-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
            @foreach ($posts as $post)
                @include('theme-video::partials._video-card', ['post' => $post])
            @endforeach
        </div>

        <div class="mt-12">
            {{ $posts->onEachSide(1)->links() }}
        </div>
    @else
        <p class="py-24 text-center text-zinc-500">{{ __('No videos found.') }}</p>
    @endif
</main>

@include('theme-video::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
