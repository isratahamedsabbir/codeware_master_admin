@php
    $checkoutLines = \App\Support\Cart::lines();
    $checkoutItems = $checkoutLines->map(fn (array $line) => [
        'item_id' => (string) $line['product_id'],
        'item_name' => $line['product']->name,
        'price' => (float) ($line['discount_price'] ?? $line['unit_price']),
        'quantity' => $line['quantity'],
    ])->values()->all();
@endphp
@if ($checkoutLines->isNotEmpty())
    @push('datalayer')
    <script>
        dataLayer.push({ ecommerce: null });
        dataLayer.push({
            event: 'begin_checkout',
            ecommerce: {
                currency: @json(\App\Models\Setting::get('currency_code', 'BDT')),
                value: {{ (float) \App\Support\Cart::subtotal() }},
                items: @json($checkoutItems),
            },
        });
    </script>
    @endpush
@endif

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
        ['label' => __('My cart'), 'url' => route('cart')],
        ['label' => __('Checkout'), 'url' => null],
    ];
@endphp

<div class="mx-auto max-w-7xl px-4 sm:px-6">
    @include('theme-classic_ecommerce::partials._page-banner', [
        'title' => __('Checkout'),
        'crumbs' => $crumbs,
        'aside' => auth()->check() ? null : __('Checking out as a guest. An account will be created with your email.'),
    ])
</div>

<livewire:frontend.checkout />

@include('theme-classic_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>