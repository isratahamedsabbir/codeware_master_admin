<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
    @include('theme-company::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-800 antialiased">
@include('partials._custom-code-body-open')

@include('theme-company::partials._header')

<main>
    <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
        <a href="{{ route('portfolio.projects') }}" class="text-sm text-zinc-500 hover:underline">← {{ __('All projects') }}</a>
        @if (filled($item->category))<p class="mt-4 text-xs font-bold uppercase tracking-widest" style="color: var(--co-accent)">{{ $item->category }}</p>@endif
        <h1 class="mt-2 text-3xl font-extrabold leading-tight tracking-tight text-zinc-900 sm:text-5xl">{{ $item->title }}</h1>
        @if (filled($item->summary))<p class="mt-4 text-lg text-zinc-600">{{ $item->summary }}</p>@endif

        @include('theme-company::partials._portfolio-meta')

        @if (filled($item->featured_image))
            <img src="{{ $item->featured_image }}" alt="{{ $item->title }}" fetchpriority="high" width="1200" height="750" class="mt-8 w-full rounded-2xl object-cover">
        @endif

        @if (filled($item->description))
            <div class="co-prose mt-8 whitespace-pre-line">{{ $item->description }}</div>
        @endif
    </article>

    @include('theme-company::partials._portfolio-more')
</main>

@include('theme-company::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
