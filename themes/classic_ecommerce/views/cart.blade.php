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
        ['label' => __('Home'), 'url' => route('home')],
        ['label' => __('My cart'), 'url' => null],
    ];
@endphp

<div class="mx-auto max-w-7xl px-4 sm:px-6">
    @include('theme-classic_ecommerce::partials._page-banner', ['title' => __('My cart'), 'crumbs' => $crumbs])
</div>

<livewire:frontend.cart-page />

@include('theme-classic_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>