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
    $category = ($post->category?->page && $post->category->status === 'active') ? $post->category : null;
@endphp

<main>
    <article class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        @if ($category)
            <a href="{{ route('blog', ['category' => $category->page->slug]) }}" class="text-xs font-bold uppercase tracking-widest hover:underline" style="color: var(--co-accent)">{{ $category->name }}</a>
        @endif
        <h1 class="mt-2 text-3xl font-extrabold leading-tight tracking-tight text-zinc-900 sm:text-5xl" {!! \App\Support\SiteEditor::postTitle($post) !!}>{{ $post->title }}</h1>
        <p class="mt-4 text-sm text-zinc-500">
            @if ($post->user?->name){{ $post->user->name }} · @endif
            @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->toDisplay() }}</time>@endif
        </p>

        @if (filled($post->featured_image))
            <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" fetchpriority="high" width="1200" height="675" class="mt-8 aspect-[16/9] w-full rounded-2xl object-cover">
        @endif

        @if (filled($post->description))
            <div class="co-prose mt-8">@richtext($post->description)</div>
        @endif

        @if (\App\Support\Features::enabled('comments'))
            <div class="mt-12 border-t border-zinc-200 pt-10">
                <livewire:frontend.blog-comments :post-id="$post->id" :key="'post-comments-'.$post->id" />
            </div>
        @endif
    </article>

    @if ($related->isNotEmpty())
        <section class="bg-zinc-50 px-4 py-14 sm:px-6">
            <div class="mx-auto max-w-6xl">
                <h2 class="text-2xl font-bold text-zinc-900">{{ __('More news') }}</h2>
                <div class="mt-6 grid gap-6 md:grid-cols-3">
                    @foreach ($related as $relatedPost)
                        @include('theme-company::partials._post-card', ['post' => $relatedPost])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</main>

@include('theme-company::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
