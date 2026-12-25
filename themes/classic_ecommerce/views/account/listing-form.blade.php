<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
</head>
<body class="bg-page-bg font-storefront text-sf-text antialiased">

@include('theme-classic_ecommerce::partials._header')

@php
    $crumbs = [
        ['label' => __('Home'), 'url' => route('home')],
        ['label' => __('My Account'), 'url' => route('account.dashboard')],
        ['label' => __('Add Product'), 'url' => null],
    ];
@endphp

<main>
    @include('theme-classic_ecommerce::partials._breadcrumbs', ['crumbs' => $crumbs])

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-0 sm:px-6">
        <div class="flex flex-col gap-6 lg:flex-row lg:gap-8">
            @include('theme-classic_ecommerce::account.partials._account-nav')

            <div class="w-full max-w-3xl flex-1 space-y-5">
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-7">
                    <h1 class="mb-5 text-xl font-bold text-sf-heading">{{ isset($productId) ? __('Edit product') : __('Add product') }}</h1>
                    <livewire:frontend.account.listing-form :product-id="$productId ?? null" />
                </div>
            </div>
        </div>
    </div>
</main>

@include('theme-classic_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
