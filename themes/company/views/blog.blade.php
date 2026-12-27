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

@php
    $activeCategory = (string) request()->query('category', '');
@endphp

<main class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
    <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl">{{ __('News') }}</h1>

    @if ($categories->isNotEmpty())
        <nav aria-label="{{ __('Blog categories') }}" class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('blog') }}" class="rounded-full px-4 py-1.5 text-xs font-semibold {{ $activeCategory === '' ? 'text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}" @if ($activeCategory === '') style="background: var(--co-accent)" @endif>{{ __('All') }}</a>
            @foreach ($categories as $category)
                <a href="{{ route('blog', ['category' => $category->page->slug]) }}" class="rounded-full px-4 py-1.5 text-xs font-semibold {{ $activeCategory === $category->page->slug ? 'text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}" @if ($activeCategory === $category->page->slug) style="background: var(--co-accent)" @endif>{{ $category->name }}</a>
            @endforeach
        </nav>
    @endif

    @if ($posts->isNotEmpty())
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                @include('theme-company::partials._post-card', ['post' => $post])
            @endforeach
        </div>
        <div class="mt-12">{{ $posts->onEachSide(1)->links() }}</div>
    @else
        <p class="py-20 text-center text-zinc-500">{{ __('Nothing here yet.') }}</p>
    @endif
</main>

@include('theme-company::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
