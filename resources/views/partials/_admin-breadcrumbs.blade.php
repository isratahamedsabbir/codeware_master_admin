@php
    // $routeName can be passed explicitly by a component that @includes this
    // partial from inside its own reactive template (rather than via the
    // @push('page-header-actions') stack, which only ever renders once, on
    // the initial full-page load) — request()->route() reflects Livewire's
    // internal update endpoint, not the page's own route, on every
    // subsequent wire:click round trip, breaking the breadcrumb otherwise.
    $routeName ??= request()->route()?->getName() ?? 'admin.dashboard';
    $segments  = explode('.', $routeName);
    $resource  = $segments[1] ?? 'dashboard';
    $pageTitle = $title ?? ucwords(str_replace(['-', '_'], ' ', $resource));
    $sectionMap = [
        'products'           => ['Products', 'admin.products'],
        'orders'             => ['Sales', 'admin.orders'],
        'coupons'            => ['Taxonomy', 'admin.categories'],
        'discounts'          => ['Taxonomy', 'admin.categories'],
        'flash-deals'        => ['Taxonomy', 'admin.categories'],
        'types'              => ['Taxonomy', 'admin.types'],
        'groups'             => ['Taxonomy', 'admin.groups'],
        'categories'         => ['Taxonomy', 'admin.categories'],
        'tags'               => ['Taxonomy', 'admin.categories'],
        'product-brands'     => ['Taxonomy', 'admin.categories'],
        'advertisements'     => ['Taxonomy', 'admin.categories'],
        'shipping-methods'   => ['Sales', 'admin.shipping-methods'],
        'contacts'           => ['Client Queries', 'admin.contacts'],
        'comments'           => ['Client Queries', 'admin.contacts'],
        'reviews'            => ['Client Queries', 'admin.contacts'],
        'subscribers'        => ['Client Queries', 'admin.contacts'],
        'careers'            => ['Careers', 'admin.careers'],
        'career-applications' => ['Careers', 'admin.careers'],
        'reports'            => ['Sales', 'admin.reports.orders'],
        'media-library'      => ['Library & Settings', 'admin.media-library'],
        'settings'           => ['Library & Settings', 'admin.settings'],
        'seo'                => ['Library & Settings', 'admin.seo'],
        'social'             => ['Library & Settings', 'admin.social'],
        'mobile-apps'        => ['Library & Settings', 'admin.mobile-apps'],
        'features'           => ['Library & Settings', 'admin.features'],
        'email-templates'    => ['Library & Settings', 'admin.email-templates'],
        'file-manager'       => ['Library & Settings', 'admin.file-manager'],
        'menu'               => ['Library & Settings', 'admin.menu'],
        'pages'              => ['Pages', 'admin.pages'],
        'cms'                => ['Pages', 'admin.pages'],
        'history'            => ['Library & Settings', 'admin.history'],
        'payment-gateways'   => ['Library & Settings', 'admin.payment-gateways'],
        'crm'                => ['Library & Settings', 'admin.crm'],
        'roles'              => ['Access Control', 'admin.roles'],
        'permissions'        => ['Access Control', 'admin.permissions'],
        'users'              => ['Access Control', 'admin.users'],
        'languages'          => [__('Localization'), 'admin.languages'],
        'translations'       => [__('Localization'), 'admin.translations'],
        'advance'            => ['Advance', 'admin.advance.sitemap'],
        'countries'          => ['Location', 'admin.countries'],
        'divisions'          => ['Location', 'admin.countries'],
        'districts'          => ['Location', 'admin.countries'],
        'upazilas'           => ['Location', 'admin.countries'],
    ];
    $section = $sectionMap[$resource] ?? null;
@endphp

<flux:breadcrumbs>
    <flux:breadcrumbs.item :href="route('admin.dashboard')" wire:navigate.hover>Home</flux:breadcrumbs.item>
    @if ($section)
        <flux:breadcrumbs.item :href="route($section[1])" wire:navigate.hover>{{ $section[0] }}</flux:breadcrumbs.item>
    @endif
    <flux:breadcrumbs.item>{{ $pageTitle }}</flux:breadcrumbs.item>
</flux:breadcrumbs>
