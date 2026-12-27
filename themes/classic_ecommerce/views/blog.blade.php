<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
</head>
<body class="bg-page-bg font-storefront text-sf-text antialiased">
@include('partials._custom-code-body-open')

@include('theme-classic_ecommerce::partials._header')

@php
    $activeCategory = (string) request()->query('category', '');
    $crumbs = [
        ['label' => __('Home'), 'url' => url('/')],
        ['label' => __('Blog'), 'url' => null],
    ];
@endphp

<main class="mx-auto max-w-7xl px-4 pb-0 pt-0 sm:px-6">
    @include('theme-classic_ecommerce::partials._page-banner', ['title' => __('Blog'), 'crumbs' => $crumbs])

    @if ($categories->isNotEmpty())
        <nav aria-label="{{ __('Blog categories') }}" class="mb-7 border-b border-zinc-200 pb-5">
            @if ($activeCategory !== '')
                <div class="mb-3 flex items-center justify-end">
                    <a href="{{ route('blog') }}" class="shrink-0 text-xs font-semibold text-brand hover:underline">{{ __('Clear filter') }}</a>
                </div>
            @endif
            <div class="no-scrollbar -mx-4 flex snap-x snap-mandatory items-center gap-2 overflow-x-auto overscroll-x-contain px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
                <a href="{{ route('blog') }}" @if ($activeCategory === '') aria-current="page" @endif
                    class="inline-flex shrink-0 snap-start items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition {{ $activeCategory === '' ? 'bg-brand text-white shadow-sm' : 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:text-brand hover:ring-brand/40' }}">
                    {{ __('All') }}
                </a>
                @foreach ($categories as $category)
                    @php $isActiveCategory = $activeCategory === $category->slug; @endphp
                    <a href="{{ route('blog', ['category' => $category->slug]) }}" @if ($isActiveCategory) aria-current="page" @endif
                        class="inline-flex shrink-0 snap-start items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition {{ $isActiveCategory ? 'bg-brand text-white shadow-sm' : 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:text-brand hover:ring-brand/40' }}">
                        <span>{{ $category->name }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[11px] leading-none {{ $isActiveCategory ? 'bg-white/20 text-white' : 'bg-zinc-100 text-zinc-500' }}">{{ $category->posts_count }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    @if ($posts->isNotEmpty())
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                <article class="group relative flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm transition hover:-translate-y-1 hover:border-brand/30 hover:shadow-xl">
                    @include('partials._admin-record-edit-link', ['url' => route('admin.posts.edit', $post->id), 'label' => 'Edit post'])
                    <a href="{{ \App\Support\UrlStructure::url('post', $post->slug) }}" class="flex flex-1 flex-col">
                        <div class="relative aspect-[16/10] overflow-hidden bg-zinc-100">
                            @if ($post->featured_image)
                                <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" loading="lazy" decoding="async" width="800" height="500"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            @else
                                <div class="flex h-full items-center justify-center bg-brand/5 text-brand">
                                    <x-storefront.no-image class="h-16 w-16" />
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                @if ($post->category?->page)
                                    <span class="rounded-full bg-brand/10 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-brand">{{ $post->category->name }}</span>
                                @endif
                                @if ($post->published_at)
                                    <span class="text-xs text-zinc-500">{{ $post->published_at->toDisplay() }}</span>
                                @endif
                            </div>
                            <h2 class="text-lg font-bold text-sf-heading group-hover:text-brand">{{ $post->title }}</h2>
                            @php
                                $postShortDescription = $post->getTranslation('short_description', app()->getLocale(), false);
                                $postLegacyDescription = is_array($post->description)
                                    ? ($post->description[app()->getLocale()] ?? $post->description['en'] ?? reset($post->description))
                                    : $post->description;
                                $postDescriptionText = trim(html_entity_decode(strip_tags((string) ($postShortDescription ?: $postLegacyDescription))));
                            @endphp
                            @if ($postDescriptionText !== '')
                                <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-zinc-500">
                                    {{ \Illuminate\Support\Str::limit($postDescriptionText, 180) }}
                                </p>
                            @endif
                            @if ($post->user?->name)
                                <p class="mt-3 inline-flex items-center gap-1.5 text-xs text-zinc-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a8.25 8.25 0 0 1 15 0" />
                                    </svg>
                                    {{ $post->user->name }}
                                </p>
                            @endif
                            <div class="mt-auto flex items-center justify-between border-t border-zinc-100 pt-4 text-xs text-zinc-500">
                                <span>{{ __(':min min read', ['min' => $post->reading_time]) }}</span>
                                <span class="inline-flex items-center gap-3">
                                    <span class="inline-flex items-center gap-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        {{ $post->views }}
                                    </span>
                                    <span class="font-semibold text-brand group-hover:underline">{{ __('Read more') }} →</span>
                                </span>
                            </div>
                        </div>
                    </a>
                </article>
            @endforeach
        </div>
        @if ($posts->hasPages())
            <div class="mt-10">
                {{ $posts->links() }}
            </div>
        @endif
    @else
        <div class="flex flex-col items-center justify-center rounded-card border border-dashed border-zinc-200 py-24 text-center">
            <h2 class="text-lg font-semibold text-sf-heading">{{ __('No posts published yet') }}</h2>
            <a href="{{ route('shop') }}" class="mt-5 rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-90">
                {{ __('Continue shopping') }}
            </a>
        </div>
    @endif
</main>

@include('theme-classic_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
