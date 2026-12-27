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
    $user = auth()->user();
    $crumbs = [
        ['label' => __('Home'), 'url' => route('home')],
        ['label' => __('My Account'), 'url' => null],
    ];
@endphp

<main>
    @include('theme-classic_ecommerce::partials._breadcrumbs', ['crumbs' => $crumbs])

    <div class="mx-auto max-w-7xl px-4 pb-12 pt-0 sm:px-6">
        <div class="flex flex-col gap-6 lg:flex-row lg:gap-8">
            @include('theme-classic_ecommerce::account.partials._account-nav')

            <div class="min-w-0 flex-1 space-y-6">
                @include('frontend.partials._verify-email-notice')
                <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-brand to-brand/80 px-6 py-7 text-white shadow-sm sm:px-8">
                    <p class="text-sm font-semibold text-white/75">{{ __('CUSTOMER ACCOUNT') }}</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ __('Welcome back, :name', ['name' => $user->name]) }}</h1>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-white/80">{{ __('Manage your profile, keep track of your orders and access your digital downloads.') }}</p>
                </section>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm transition hover:shadow-md">
                        <h2 class="text-sm font-bold uppercase tracking-wide text-zinc-500">{{ __('Profile') }}</h2>
                        <p class="mt-2 text-base font-semibold text-sf-text">{{ $user->name }}</p>
                        <p class="mt-0.5 break-all text-sm text-gray-600">{{ $user->email }}</p>
                        <a href="{{ route('account.profile') }}"
                            class="mt-3 inline-block text-sm font-semibold text-brand hover:underline">
                            {{ __('Edit profile') }}
                        </a>
                    </div>

                    <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm transition hover:shadow-md">
                        <h2 class="text-sm font-bold uppercase tracking-wide text-zinc-500">{{ __('Orders') }}</h2>
                        <p class="mt-2 text-3xl font-bold text-sf-text">{{ $orderCount }}</p>
                        <p class="text-sm text-gray-600">{{ trans_choice('order placed|orders placed', $orderCount) }}</p>
                        <a href="{{ route('account.orders') }}"
                            class="mt-3 inline-block text-sm font-semibold text-brand hover:underline">
                            {{ __('View all orders') }}
                        </a>
                    </div>
                </div>

                @include('theme-classic_ecommerce::account.partials._my-downloads')

                <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 sm:px-6">
                        <div><h2 class="text-base font-bold text-sf-text">{{ __('Recent orders') }}</h2><p class="mt-0.5 text-xs text-zinc-500">{{ __('Your latest purchases and their current status.') }}</p></div>
                        @if ($orders->isNotEmpty())
                            <a href="{{ route('account.orders') }}" class="text-sm font-semibold text-brand hover:underline">{{ __('View all') }}</a>
                        @endif
                    </div>

                    @if ($orders->isEmpty())
                        <div class="px-5 py-12 text-center">
                            <p class="text-sm text-gray-500">{{ __('You have not placed any orders yet.') }}</p>
                            <a href="{{ route('shop') }}"
                                class="mt-4 inline-block rounded-full bg-sf-button px-6 py-2.5 text-sm font-semibold text-sf-button-text transition hover:opacity-90">
                                {{ __('Start shopping') }}
                            </a>
                        </div>
                    @else
                        <ul class="divide-y divide-zinc-100">
                            @foreach ($orders as $order)
                                <li class="flex flex-col gap-3 px-5 py-4 transition hover:bg-zinc-50/70 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                    <div>
                                        <a href="{{ route('account.orders.show', $order->order_number) }}"
                                            class="font-semibold text-sf-text hover:text-brand">
                                            {{ $order->order_number }}
                                        </a>
                                        <p class="text-xs text-gray-500">{{ $order->created_at?->toDisplay() }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        @include('theme-classic_ecommerce::account.partials._status-badge', ['status' => $order->status])
                                        <span class="text-sm font-bold text-sf-text">{{ format_money($order->total) }}</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </div>
</main>

@include('theme-classic_ecommerce::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
