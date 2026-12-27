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
    $videos = \Themes\Video\Support\VideoFeed::latest();
    $chips = \Themes\Video\Support\VideoFeed::chips();
@endphp

<main class="mx-auto max-w-[1800px] px-4 sm:px-6">
    @include('theme-video::partials._chips')

    @if ($videos->isNotEmpty())
        <div class="mt-3 grid gap-x-4 gap-y-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
            @foreach ($videos as $post)
                @include('theme-video::partials._video-card', ['post' => $post])
            @endforeach
        </div>

        <p class="mt-10 text-center">
            <a href="{{ route('blog') }}" class="inline-block rounded-full border border-zinc-300 px-5 py-2 text-sm font-semibold hover:bg-zinc-100">{{ __('Browse all videos') }}</a>
        </p>
    @else
        <div class="py-24 text-center text-zinc-500">
            <p class="text-lg font-semibold text-zinc-700">{{ __('No videos yet') }}</p>
            <p class="mt-1 text-sm">{{ __('Publish a post with an uploaded video and it will appear here.') }}</p>
        </div>
    @endif
</main>

@include('theme-video::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
