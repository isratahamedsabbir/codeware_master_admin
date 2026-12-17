{{-- Breadcrumb-only trail for pages without a title banner: same look as every other page (the shared page banner). --}}
@php
    $crumbs = $crumbs ?? [['label' => __('Home'), 'url' => url('/')]];
@endphp

<div class="mx-auto max-w-7xl px-4 sm:px-6">
    @include('theme-classic_ecommerce::partials._page-banner', [
        'title' => collect($crumbs)->last()['label'] ?? '',
        'tag' => 'p',
        'crumbs' => $crumbs,
    ])
</div>
