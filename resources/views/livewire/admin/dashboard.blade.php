@php
    // Everything the Display options dropdown can hide. The Low Stock card is
    // only offered while the Products feature is on, because it is not rendered
    // otherwise and a toggle for it would do nothing.
    $dashboardCards = [
        'products' => ['label' => 'Products', 'icon' => 'cube', 'group' => 'stats', 'accent' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
        'posts' => ['label' => 'Posts', 'icon' => 'document-text', 'group' => 'stats', 'accent' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400'],
        'pages' => ['label' => 'Pages', 'icon' => 'document', 'group' => 'stats', 'accent' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400'],
        'media' => ['label' => 'Media files', 'icon' => 'photo', 'group' => 'stats', 'accent' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400'],
        'services' => ['label' => 'Services', 'icon' => 'wrench-screwdriver', 'group' => 'stats', 'accent' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-400'],
        'users' => ['label' => 'Users', 'icon' => 'users', 'group' => 'stats', 'accent' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400'],
        'orders' => ['label' => 'Orders', 'icon' => 'shopping-bag', 'group' => 'stats', 'accent' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'],
        'contacts' => ['label' => 'Contacts', 'icon' => 'envelope', 'group' => 'stats', 'accent' => 'bg-teal-50 text-teal-600 dark:bg-teal-500/15 dark:text-teal-400'],
        'overview' => ['label' => 'Workspace overview', 'icon' => 'chart-bar', 'group' => 'charts', 'accent' => 'bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary'],
        'post-status' => ['label' => 'Posts by status', 'icon' => 'chart-pie', 'group' => 'charts', 'accent' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400'],
        'low-stock' => ['label' => 'Low stock alerts', 'icon' => 'exclamation-triangle', 'group' => 'alerts', 'accent' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'],
    ];

    if (! $productsEnabled) {
        unset($dashboardCards['low-stock']);
    }

    // Cards whose feature is off (or that only an Admin may see) are not rendered,
    // so they are not offered in the Display options either.
    foreach (['services' => $servicesEnabled, 'users' => $usersEnabled, 'orders' => $ordersEnabled, 'contacts' => $contactsEnabled] as $cardId => $available) {
        if (! $available) {
            unset($dashboardCards[$cardId]);
        }
    }

    // Per-permission: drop the cards (and the charts built from them) for
    // sections this account cannot open.
    foreach ($deniedCards as $cardId) {
        unset($dashboardCards[$cardId]);
    }

    if (in_array('posts', $deniedCards, true)) {
        unset($dashboardCards['post-status']);
    }

    if ($deniedCards !== []) {
        unset($dashboardCards['overview']);
    }

    // Every stat card, rendered by one loop below. The footer line never repeats
    // the big number: when everything is new this month it says so in words.
    $monthNote = fn (int $total, int $month): array => match (true) {
        $total === 0 => ['text' => 'Nothing added yet', 'up' => false],
        $month === 0 => ['text' => 'No new this month', 'up' => false],
        $month >= $total => ['text' => 'All added this month', 'up' => true],
        default => ['text' => '+'.number_format($month).' this month', 'up' => true],
    };

    $postNote = match (true) {
        $totalPosts === 0 => ['text' => 'Nothing added yet', 'up' => false],
        $draftPosts > 0 => ['text' => number_format($draftPosts).' '.\Illuminate\Support\Str::plural('draft', $draftPosts).' pending', 'up' => false],
        default => ['text' => 'All published', 'up' => true],
    };

    $statCards = array_filter([
        'products' => ['route' => 'admin.products', 'total' => $totalProducts, 'note' => $monthNote($totalProducts, $productsThisMonth)],
        'posts' => ['route' => 'admin.posts', 'total' => $totalPosts, 'note' => $postNote],
        'pages' => ['route' => 'admin.pages', 'total' => $totalPages, 'note' => $monthNote($totalPages, $pagesThisMonth)],
        'media' => ['route' => 'admin.media-library', 'total' => $totalMedia, 'note' => ['text' => $totalMediaSize.' used', 'up' => false]],
        'services' => ['route' => 'admin.services', 'total' => $totalServices, 'note' => $monthNote($totalServices, $servicesThisMonth)],
        'users' => ['route' => 'admin.users', 'total' => $totalUsers, 'note' => $monthNote($totalUsers, $usersThisMonth)],
        'orders' => ['route' => 'admin.orders', 'total' => $totalOrders, 'note' => $monthNote($totalOrders, $ordersThisMonth)],
        'contacts' => ['route' => 'admin.contacts', 'total' => $totalContacts, 'note' => $monthNote($totalContacts, $contactsThisMonth)],
    ], fn ($id) => isset($dashboardCards[$id]), ARRAY_FILTER_USE_KEY);

    // Three per row when that fills the last row better than four would.
    $statColumns = in_array(count($statCards), [3, 5, 6], true) ? 'lg:grid-cols-3' : 'lg:grid-cols-4';

    $dashboardCardGroups = [
        'stats' => 'Stat cards',
        'charts' => 'Charts',
        'alerts' => 'Alerts',
    ];
@endphp

<div class="max-w-[1600px]"
     x-data="{
         cardIds: [@foreach (array_keys($dashboardCards) as $cardId)'{{ $cardId }}'@if (! $loop->last), @endif @endforeach],
         isCardHidden(id) {
             return $store.screenEls.isHidden('dashboard', id);
         },
         allCardsHidden() {
             return this.cardIds.length > 0 && this.cardIds.every(id => this.isCardHidden(id));
         },
         showAllCards() {
             $store.screenEls.showAll('dashboard');
         },
     }">

    {{-- Greeting hero --}}
    <div class="admin-dashboard-hero flex flex-col lg:flex-row lg:items-center justify-between gap-4 rounded-xl! px-5 py-4 mb-6">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-extrabold tracking-tight text-zinc-900">Welcome back, {{ auth()->user()->name }}</h1>
            </div>
            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-zinc-500 font-medium">
                <span class="inline-flex items-center gap-1.5">
                    <flux:icon.calendar class="size-4 text-primary" />
                    {{ now()->toDisplay('l, d F Y') }}
                </span>
            </div>
        </div>

        <div class="flex items-center gap-3 lg:justify-end">
            <div class="hidden lg:flex items-center -space-x-2">
                <span class="size-9 rounded-full bg-primary/10 text-primary flex items-center justify-center ring-2 ring-white">
                    <flux:icon.sparkles class="size-4" />
                </span>
                <span class="size-9 rounded-full bg-secondary/10 text-secondary flex items-center justify-center ring-2 ring-white">
                    <flux:icon.chart-pie class="size-4" />
                </span>
                <span class="size-9 rounded-full bg-indigo-50 text-indigo-500 flex items-center justify-center ring-2 ring-white">
                    <flux:icon.square-2-stack class="size-4" />
                </span>
            </div>

        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $statColumns }} gap-4 mb-6"
         x-show="{{ \Illuminate\Support\Js::from(array_keys($statCards)) }}.some(id => ! isCardHidden(id))">
        @foreach ($statCards as $cardId => $card)
            <a href="{{ route($card['route']) }}" wire:navigate.hover
               x-show="! isCardHidden('{{ $cardId }}')"
               class="admin-card group block p-4 no-underline shadow-sm! border-0! transition duration-200 hover:-translate-y-0.5 hover:shadow-md!">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl {{ $dashboardCards[$cardId]['accent'] }}">
                        <x-dynamic-component :component="'flux::icon.'.$dashboardCards[$cardId]['icon']" class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-zinc-500">{{ $dashboardCards[$cardId]['label'] }}</p>
                        <p class="mt-0.5 text-2xl font-extrabold leading-7 tracking-tight text-zinc-900 tabular-nums">{{ number_format($card['total']) }}</p>
                    </div>
                    <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-300 transition group-hover:translate-x-0.5 group-hover:text-primary" />
                </div>
                <p @class([
                    'mt-3 flex items-center gap-1.5 border-t border-zinc-100 pt-2.5 text-xs font-medium',
                    'text-emerald-600' => $card['note']['up'],
                    'text-zinc-400' => ! $card['note']['up'],
                ])>
                    @if ($card['note']['up'])
                        <flux:icon.arrow-trending-up class="size-3.5" />
                    @endif
                    {{ $card['note']['text'] }}
                </p>
            </a>
        @endforeach
    </div>

    {{-- Charts --}}
    @if ($deniedCards === [])
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6"
         x-show="! isCardHidden('overview') || ! isCardHidden('post-status')">
        <div class="admin-card p-5 shadow-sm! lg:col-span-2 relative overflow-hidden"
             x-show="! isCardHidden('overview')">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <flux:icon.chart-bar class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-zinc-800">Workspace overview</h2>
                        <p class="text-xs text-zinc-400 mt-0.5">Content distribution across your workspace</p>
                    </div>
                </div>
                <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-primary/5 px-3 py-1 text-xs font-semibold text-primary tabular-nums ring-1 ring-primary/10">
                    <span class="size-1.5 rounded-full bg-primary"></span>
                    {{ number_format($totalProducts + $totalPosts + $totalPages + $totalMedia) }} items
                </span>
            </div>
            <div class="h-64">
                <canvas id="admin-content-bar-chart"
                    data-labels="{{ json_encode(['Products', 'Posts', 'Pages', 'Media']) }}"
                    data-values="{{ json_encode([$totalProducts, $totalPosts, $totalPages, $totalMedia]) }}"></canvas>
            </div>
        </div>

        <div class="admin-card p-5 shadow-sm! relative overflow-hidden"
             x-show="! isCardHidden('post-status')"
             x-bind:class="isCardHidden('overview') ? 'lg:col-span-3' : ''">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="size-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 ring-1 ring-emerald-100">
                        <flux:icon.chart-pie class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-zinc-800">Posts by status</h2>
                        <p class="text-xs text-zinc-400 mt-0.5">Publishing breakdown</p>
                    </div>
                </div>
            </div>
            @if ($totalPosts > 0)
                <div class="h-56">
                    <canvas id="admin-posts-donut-chart"
                        data-labels="{{ json_encode(['Published', 'Draft']) }}"
                        data-values="{{ json_encode([$publishedPosts, $draftPosts]) }}"></canvas>
                </div>
                <div class="flex items-center justify-center gap-4 mt-3 text-xs font-medium text-zinc-500">
                    <span class="flex items-center gap-1.5">
                        <span class="admin-chart-legend-dot bg-chart-published"></span>
                        Published ({{ $publishedPosts }})
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="admin-chart-legend-dot bg-chart-draft"></span>
                        Draft ({{ $draftPosts }})
                    </span>
                </div>
            @else
                <div class="h-48 flex flex-col items-center justify-center gap-2 text-zinc-400">
                    <flux:icon.chart-pie class="size-8 text-zinc-200" />
                    <p class="text-sm font-medium">No posts yet.</p>
                </div>
            @endif
        </div>
    </div>
    @endif

    @assets
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" crossorigin="anonymous"></script>
    @endassets

    @script
        <script>
            (() => {
                const rootStyles = getComputedStyle(document.documentElement);
                const cssColor = (name) => rootStyles.getPropertyValue(name).trim();

                const barColors = ['--color-chart-bar-1', '--color-chart-bar-2', '--color-chart-bar-3', '--color-chart-bar-4'].map(cssColor);
                const pieColors = ['--color-chart-published', '--color-chart-draft'].map(cssColor);
                const tooltipBg = cssColor('--color-chart-tooltip-bg');
                const axisTextColor = cssColor('--color-chart-axis-text');
                const gridColor = cssColor('--color-chart-grid');
                const categoryTextColor = cssColor('--color-chart-category-text');
                const white = cssColor('--color-white');
                const charts = {};

                const destroy = (id) => {
                    if (charts[id]) {
                        charts[id].destroy();
                        delete charts[id];
                    }
                };

                const renderCharts = () => {
                    const barCanvas = document.getElementById('admin-content-bar-chart');
                    if (barCanvas) {
                        destroy('bar');
                        charts.bar = new Chart(barCanvas, {
                            type: 'bar',
                            data: {
                                labels: JSON.parse(barCanvas.dataset.labels),
                                datasets: [{
                                    data: JSON.parse(barCanvas.dataset.values),
                                    backgroundColor: barColors,
                                    borderRadius: { topLeft: 7, topRight: 7, bottomLeft: 0, bottomRight: 0 },
                                    borderSkipped: false,
                                    maxBarThickness: 40,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: tooltipBg,
                                        padding: 10,
                                        cornerRadius: 8,
                                        displayColors: false,
                                    },
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: { precision: 0, color: axisTextColor, font: { size: 11 } },
                                        grid: { color: gridColor },
                                        border: { display: false },
                                    },
                                    x: {
                                        ticks: { color: categoryTextColor, font: { size: 12, weight: '600' } },
                                        grid: { display: false },
                                        border: { display: false },
                                    },
                                },
                            },
                        });
                    }

                    const donutCanvas = document.getElementById('admin-posts-donut-chart');
                    if (donutCanvas) {
                        destroy('donut');
                        charts.donut = new Chart(donutCanvas, {
                            type: 'pie',
                            data: {
                                labels: JSON.parse(donutCanvas.dataset.labels),
                                datasets: [{
                                    data: JSON.parse(donutCanvas.dataset.values),
                                    backgroundColor: pieColors,
                                    borderColor: white,
                                    borderWidth: 2,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: tooltipBg,
                                        padding: 10,
                                        cornerRadius: 8,
                                        displayColors: false,
                                    },
                                },
                            },
                        });
                    }
                };

                renderCharts();
            })();
        </script>
    @endscript

    {{-- Low Stock Alerts -- only while the Products feature is enabled. --}}
    @if ($productsEnabled)
        <div class="mb-6" x-show="! isCardHidden('low-stock')">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-bold text-zinc-800 uppercase tracking-widest inline-flex items-center gap-2">
                    <span class="size-6 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center ring-1 ring-amber-100">
                        <flux:icon.exclamation-triangle class="size-3.5" />
                    </span>
                    Low Stock Alerts
                    @if ($lowStockProducts->count() > 0)
                        <span class="rounded-full bg-amber-100 text-amber-700 px-2 py-0.5 text-[10px] font-bold tabular-nums">
                            {{ $lowStockProducts->count() }}
                        </span>
                    @endif
                </h2>
                <a href="{{ route('admin.products') }}" wire:navigate.hover
                   class="text-xs font-bold text-primary hover:text-blue-700 transition-colors flex items-center gap-1">
                    Manage Products
                    <flux:icon.chevron-right class="size-3" />
                </a>
            </div>

            <div class="admin-card shadow-sm! overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-zinc-50 text-left">
                                <th class="px-4 py-2.5 text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Product</th>
                                <th class="hidden md:table-cell px-4 py-2.5 text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Category</th>
                                <th class="px-4 py-2.5 text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Stock</th>
                                <th class="px-4 py-2.5 text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider text-right">Price</th>
                                <th class="px-4 py-2.5 text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider text-center">Status</th>
                                <th class="px-4 py-2.5 text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            @forelse ($lowStockProducts as $product)
                                <tr class="hover:bg-zinc-50/70 transition-colors">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-zinc-800">
                                            {{ $product->getTranslation('name', 'en', false) }}
                                        </p>
                                        @if ($product->code)
                                            <p class="font-mono text-[11px] text-zinc-400 leading-none mt-0.5">{{ $product->code }}</p>
                                        @endif
                                    </td>
                                    <td class="hidden md:table-cell px-4 py-3 text-zinc-500">
                                        {{ $product->categories->isNotEmpty() ? $product->categories->map(fn ($c) => $c->getTranslation('name', 'en', false))->implode(', ') : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ((int) $product->quantity === 0)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-600 border border-rose-200 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                Out of stock
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">
                                                <flux:icon.exclamation-triangle class="w-3 h-3" />
                                                {{ (int) $product->quantity }} left
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums text-zinc-700 font-medium">
                                        {{ number_format((float) $product->price, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium whitespace-nowrap
                                            {{ $product->status === 'active' ? 'bg-green-50 text-green-600 border border-green-200' : 'bg-red-50 text-red-600 border border-red-200' }}">
                                            {{ ucfirst($product->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.products.edit', $product->id) }}" wire:navigate.hover
                                           class="text-xs font-bold text-primary hover:text-blue-700 transition-colors">
                                            Restock
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center">
                                        <flux:icon.check-circle class="size-8 text-zinc-200 mx-auto mb-2" />
                                        <p class="text-sm font-medium text-zinc-400">All products are well stocked.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Shown only when every optional card is hidden, so the page never looks
         broken and there is always a way back. --}}
    <div x-show="allCardsHidden()" x-cloak class="admin-card p-10 text-center shadow-sm!">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-zinc-100 text-zinc-400">
            <flux:icon.eye-slash class="size-6" />
        </div>
        <h2 class="mt-3 text-sm font-bold text-zinc-800">All cards are hidden</h2>
        <p class="mt-1 text-xs font-medium text-zinc-400">
            Use Display options above to bring individual cards back, or show them all at once.
        </p>
        <flux:button size="sm" variant="filled" icon="eye" class="mt-4" x-on:click="showAllCards()">
            Show all cards
        </flux:button>
    </div>

    {{-- Hide/show toggles for the cards above, shown in the layout's Screen elements panel. --}}
    @push('screen-options')
        <x-admin-screen-toggles scope="dashboard" :items="$dashboardCards" />
    @endpush

</div>