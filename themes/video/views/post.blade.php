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
    $category = ($post->category?->page && $post->category->status === 'active') ? $post->category : null;
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($post->user?->name ?: $post->title), 0, 1));
@endphp

<main class="mx-auto grid max-w-[1700px] gap-6 px-4 pt-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
    <article class="min-w-0">
        {{-- Player: the uploaded video; without one, the thumbnail stands in. --}}
        <div class="aspect-video w-full overflow-hidden rounded-xl bg-black">
            @if (filled($post->video_path))
                <video src="{{ $post->video_url }}" @if (filled($post->featured_image)) poster="{{ $post->featured_image }}" @endif
                    controls playsinline preload="metadata" class="h-full w-full"></video>
            @elseif (filled($post->featured_image))
                <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" fetchpriority="high" class="h-full w-full object-contain">
            @else
                <div class="flex h-full items-center justify-center text-sm text-zinc-400">{{ __('No video uploaded for this post.') }}</div>
            @endif
        </div>

        <h1 class="mt-3 text-xl font-bold leading-snug sm:text-2xl" {!! \App\Support\SiteEditor::postTitle($post) !!}>{{ $post->title }}</h1>

        <div class="mt-3 flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-bold text-white" style="background: var(--vd-accent)">{{ $initial }}</span>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold">{{ $post->user?->name ?: config('app.name') }}</p>
                @if ($category)
                    <a href="{{ route('blog', ['category' => $category->page->slug]) }}" class="text-xs text-zinc-500 hover:underline" {!! \App\Support\SiteEditor::categoryName($category) !!}>{{ $category->name }}</a>
                @endif
            </div>
        </div>

        <div class="mt-4 rounded-xl bg-zinc-100 p-3 text-sm">
            <p class="font-semibold">
                {{ trans_choice(':count view|:count views', (int) $post->views, ['count' => number_format((int) $post->views)]) }}
                @if ($post->published_at) &middot; {{ $post->published_at->toDisplay() }}@endif
            </p>
            @if (filled($post->description))
                <div class="vd-prose mt-2">@richtext($post->description)</div>
            @endif
            @if (\App\Support\Features::enabled('tags') && $post->tags->isNotEmpty())
                <p class="mt-3 flex flex-wrap gap-x-2 text-xs font-medium text-blue-700">
                    @foreach ($post->tags as $tag)<span>#{{ $tag->name }}</span>@endforeach
                </p>
            @endif
        </div>

        @if (\App\Support\Features::enabled('comments'))
            <div class="mt-8">
                <livewire:frontend.blog-comments :post-id="$post->id" :key="'post-comments-'.$post->id" />
            </div>
        @endif
    </article>

    @if ($related->isNotEmpty())
        <aside aria-label="{{ __('Up next') }}" class="space-y-3">
            @foreach ($related as $relatedPost)
                @include('theme-video::partials._video-card', ['post' => $relatedPost, 'variant' => 'row'])
            @endforeach
        </aside>
    @endif
</main>

@include('theme-video::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
