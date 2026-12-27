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
    $crumbs = [
        ['label' => __('Home'), 'url' => url('/')],
        ['label' => __('Shop'), 'url' => route('shop')],
    ];

    if ($category->parent) {
        $crumbs[] = ['label' => $category->parent->name, 'url' => route('shop', ['category' => $category->parent->slug])];
    }

    $crumbs[] = ['label' => $category->name, 'url' => null];
@endphp

@include('theme-classic_ecommerce::partials._breadcrumbs', ['crumbs' => $crumbs])

<main class="mx-auto max-w-7xl px-4 pb-0 pt-0 sm:px-6">
    @if ($children->isNotEmpty())
        <div class="mb-8 flex flex-wrap gap-3">
            @foreach ($children as $child)
                <a href="{{ route('shop', ['category' => $child->slug]) }}"
                    class="rounded-full border border-zinc-200 px-4 py-2 text-sm font-medium text-zinc-700 transition hover:border-brand hover:text-brand">
                    {{ $child->name }}
                </a>
            @endforeach
        </div>
    @endif

    @foreach ($sections as $section)
        @continue(blank($section->localizedCards()))

        <section id="{{ $section->name }}" class="mb-10">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-5 lg:grid-cols-4" {!! \App\Support\SiteEditor::cmsList($section) !!}>
                @foreach ($section->localizedCards() as $ci => $card)
                    <div {!! \App\Support\SiteEditor::row($ci) !!} class="group overflow-hidden rounded-card border border-zinc-100 bg-white shadow-sm">
                        @if ($card['image'])
                            <div class="relative aspect-square overflow-hidden bg-zinc-100">
                                <img loading="lazy" decoding="async" src="{{ $card['image'] }}" alt="{{ $card['title'] }}" class="h-full w-full object-cover">
                            </div>
                        @endif
                        <div class="p-4">
                            @if ($card['title'])
                                <h3 class="font-semibold text-sf-heading" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'title') !!}>{{ $card['title'] }}</h3>
                            @endif
                            @if ($card['description'])
                                <p class="mt-1 text-sm text-zinc-500" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'description') !!}>{{ $card['description'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <section>
        <div class="mb-6 flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
            <div>
                <p class="text-sm text-zinc-500">{{ __(':count products found', ['count' => $products->total()]) }}</p>
            </div>
            <a href="{{ route('shop', ['category' => $category->slug]) }}" class="text-sm font-semibold text-brand hover:underline">
                {{ __('Filter in shop') }} →
            </a>
        </div>

        @if ($products->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-5 lg:grid-cols-4">
                @foreach ($products as $product)
                    @include('theme-classic_ecommerce::partials._product-card', ['product' => $product])
                @endforeach
            </div>
            @if ($products->hasPages())
                <div class="mt-10">
                    {{ $products->links() }}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center rounded-card border border-dashed border-zinc-200 py-24 text-center">
                <h2 class="text-lg font-semibold text-sf-heading">{{ __('No products in this category yet') }}</h2>
                <a href="{{ route('shop') }}" class="mt-5 rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-90">
                    {{ __('View all products') }}
                </a>
            </div>
        @endif
    </section>
</main>

@include('theme-classic_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
