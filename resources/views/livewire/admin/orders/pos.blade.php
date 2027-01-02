<div class="pos-root w-full" x-data="{
        full: false,
        get modal() { return !! $root.querySelector('[data-pos-modal]'); },
        search() { return $root.querySelector('[data-pos-search] input'); },
        toggleFull() { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen(); },
        {{-- A scanner types wherever the focus happens to be: send it to the search box. --}}
        type(e) {
            if (e.key.length !== 1 || e.key === ' ' || e.ctrlKey || e.metaKey || e.altKey || this.modal) return;
            if (e.target.closest?.('input, textarea, select, [contenteditable]')) return;
            this.search()?.focus();
        },
    }"
    x-bind:class="full && 'pos-full'"
    x-on:fullscreenchange.document="full = !! document.fullscreenElement"
    x-on:keydown.window="type($event)"
    x-on:keydown.window.f2.prevent="search()?.focus(); search()?.select()"
    x-on:keydown.window.f4.prevent="modal || $root.querySelector('[data-pos-place]:not([disabled])')?.click()"
    x-on:keydown.window.f6.prevent="modal || $wire.holdSale()"
    x-on:keydown.window.f8.prevent="toggleFull()"
    x-on:keydown.window.escape="modal && $wire.closePanels()">
    <style>
        /* Full screen: the register covers the panel. The page itself goes full screen,
           not this element, or the toasts (which live on the body) would not be seen. */
        .pos-full { position: fixed; inset: 0; z-index: 45; background: #f4f4f5; padding: 1rem; display: flex; flex-direction: column; height: 100dvh; overflow: auto; }
        html.dark .pos-full { background: #18181b; }
        .pos-full .pos-crumb { display: none; }
        .pos-full .pos-panels { flex: 1 1 auto; height: auto; min-height: 0; }
        .pos-root input[type=number]::-webkit-inner-spin-button, .pos-root input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        .pos-root input[type=number] { -moz-appearance: textfield; appearance: textfield; }
    </style>

    @push('page-header-actions')
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route($seesOrders ? 'admin.orders' : 'admin.dashboard') }}" wire:navigate>
            Back to Orders
        </flux:button>
    @endpush

    <div class="pos-crumb mb-3">
        @include('partials._admin-breadcrumbs', ['routeName' => 'admin.orders.pos', 'title' => 'POS'])
    </div>

    @php
        $defaultLogo = versioned_asset(\App\Models\Setting::get('sidebar_logo') ?: (\App\Models\Setting::get('site_icon') ?: '/default/logo.png'));
    @endphp

    {{-- App-like screen: the two panels share the viewport height and scroll on their own. --}}
    <div class="pos-panels flex flex-col gap-4 lg:h-[calc(100dvh-170px)] lg:min-h-[520px] lg:flex-row">

        {{-- ───────── Products ───────── --}}
        <section class="flex min-h-[420px] min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm ring-1 ring-zinc-900/[0.03]">
            <div class="space-y-3 border-b border-zinc-100 bg-gradient-to-b from-zinc-50 to-white p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="min-w-[220px] flex-1" data-pos-search>
                        <flux:input wire:model.live.debounce.250ms="search" wire:keydown.enter="addFirst" icon="magnifying-glass"
                            placeholder="Search or scan a barcode (F2)" autocomplete="off" autofocus />
                    </div>

                    {{-- Register status, held sales, returns, full screen --}}
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" wire:click="$set('showShift', true)" title="Cash register"
                            class="flex h-9 items-center gap-2 rounded-lg border px-3 text-[13px] font-medium shadow-sm {{ $shift ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-amber-300 bg-amber-50 text-amber-700' }}">
                            <span class="relative flex size-2"><span class="absolute inline-flex size-full rounded-full {{ $shift ? 'bg-emerald-400 animate-ping' : 'bg-amber-400' }} opacity-60"></span><span class="relative inline-flex size-2 rounded-full {{ $shift ? 'bg-emerald-500' : 'bg-amber-500' }}"></span></span> {{ $shift ? 'Register open' : 'Open register' }}
                        </button>
                        <button type="button" wire:click="$set('showHeld', true)" title="Held sales"
                            class="flex h-9 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 text-[13px] font-medium text-zinc-700 shadow-sm transition hover:border-primary hover:text-primary">
                            <flux:icon.pause-circle class="size-4" /> Held
                            @if ($heldSales->isNotEmpty())<span class="rounded-full bg-primary px-1.5 text-[10px] font-bold text-white">{{ $heldSales->count() }}</span>@endif
                        </button>
                        <button type="button" wire:click="$set('showRecent', true)" title="Recent sales: print a receipt again, or return"
                            class="flex h-9 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 text-[13px] font-medium text-zinc-700 shadow-sm transition hover:border-primary hover:text-primary">
                            <flux:icon.clock class="size-4" /> Recent
                        </button>
                        @if ($mayRefund)
                        <button type="button" wire:click="$set('showReturn', true)" title="Return / refund"
                            class="flex h-9 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 text-[13px] font-medium text-zinc-700 shadow-sm transition hover:border-primary hover:text-primary">
                            <flux:icon.arrow-uturn-left class="size-4" /> Return
                        </button>
                        @endif
                        <button type="button" title="Full screen (F8)" aria-label="Full screen" x-on:click="toggleFull()"
                            class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 shadow-sm transition hover:border-primary hover:text-primary">
                            <flux:icon.arrows-pointing-out class="size-4" />
                        </button>
                    </div>
                </div>

                {{-- Category + brand pickers: a searchable list each, instead of a long scrolling strip. --}}
                @php
                    $catName = fn ($c) => $c->getTranslation('name', 'en', false) ?: $c->getTranslation('name', 'bn', false);
                    $activeCat = $categories->firstWhere('id', (int) $categoryId);
                    $activeBrand = $brands->firstWhere('id', (int) $brandId);
                    $pickers = [
                        ['key' => 'categoryId', 'label' => 'Category', 'icon' => 'squares-2x2', 'items' => $categories, 'active' => $activeCat, 'all' => 'All categories'],
                        ['key' => 'brandId', 'label' => 'Brand', 'icon' => 'tag', 'items' => $brands, 'active' => $activeBrand, 'all' => 'All brands'],
                    ];
                @endphp
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($pickers as $pk)
                        @continue($pk['items']->isEmpty())
                        <div class="relative" x-data="{ open: false, q: '' }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" wire:key="picker-{{ $pk['key'] }}">
                            <button type="button" x-on:click="open = ! open; if (open) $nextTick(() => $refs.q.focus())"
                                class="flex h-8 items-center gap-2 rounded-lg border px-3 text-sm font-medium transition {{ $pk['active'] ? 'border-primary bg-primary/10 text-primary' : 'border-zinc-200 bg-white text-zinc-700 hover:border-primary' }}">
                                <x-dynamic-component :component="'flux::icon.'.$pk['icon']" class="size-4" />
                                <span class="text-zinc-400">{{ $pk['label'] }}:</span>
                                <span class="max-w-[160px] truncate">{{ $pk['active'] ? $catName($pk['active']) : 'All' }}</span>
                                <flux:icon.chevron-down class="size-4 text-zinc-400" />
                            </button>

                            <div x-show="open" x-cloak x-transition.origin.top.left
                                class="absolute left-0 z-30 mt-2 w-[min(560px,92vw)] rounded-xl border border-zinc-200 bg-white p-3 shadow-xl">
                                <input x-ref="q" x-model="q" type="text" placeholder="Search {{ strtolower($pk['label']) }}…"
                                    class="mb-3 h-10 w-full rounded-lg border border-zinc-200 px-3 text-sm shadow-xs outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                                <div class="grid max-h-72 grid-cols-2 gap-1.5 overflow-y-auto pr-1 sm:grid-cols-3">
                                    <button type="button" x-show="! q" x-on:click="$wire.set('{{ $pk['key'] }}', ''); open = false"
                                        class="flex items-center justify-between rounded-lg px-3 py-2 text-left text-sm {{ $pk['active'] ? 'text-zinc-700 hover:bg-zinc-50' : 'bg-primary font-semibold text-white' }}">
                                        <span>{{ $pk['all'] }}</span>
                                    </button>
                                    @foreach ($pk['items'] as $item)
                                        @php $on = (string) ${$pk['key']} === (string) $item->id; @endphp
                                        <button type="button" wire:key="{{ $pk['key'] }}-{{ $item->id }}"
                                            x-show="! q || @js(mb_strtolower($catName($item))).includes(q.toLowerCase())"
                                            x-on:click="$wire.set('{{ $pk['key'] }}', '{{ $item->id }}'); open = false"
                                            class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition {{ $on ? 'bg-primary font-semibold text-white' : 'text-zinc-700 hover:bg-primary/10' }}">
                                            <span class="truncate">{{ $catName($item) }}</span>
                                            <span class="shrink-0 rounded-full px-1.5 text-[11px] tabular-nums {{ $on ? 'bg-white/20 text-white' : 'bg-zinc-100 text-zinc-500' }}">{{ $item->products_count }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    {{-- Active filters, one tap to drop each --}}
                    @if ($categoryId !== '' || $brandId !== '' || $search !== '')
                        <button type="button" wire:click="resetFilters" class="ml-auto flex h-8 items-center gap-1 rounded-lg px-2.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                            <flux:icon.x-mark class="size-4" /> Reset filters
                        </button>
                    @endif
                </div>
            </div>

            <div class="flex-1 overflow-y-auto bg-zinc-100/60 p-4">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                    @forelse ($products as $product)
                        @php
                            $stocked = $product->inStock();
                            $sale = $product->hasDiscount() ? (float) $product->discount_price : null;
                            $off = $sale !== null ? \App\Models\Product::percentOff((float) $product->price, $sale) : null;
                            $inCart = collect($cart)->where('product_id', $product->id)->sum('quantity');
                            $name = $product->getTranslation('name', 'en', false) ?: $product->getTranslation('name', 'bn', false);
                        @endphp
                        <button type="button" wire:key="p-{{ $product->id }}" wire:click="addProduct({{ $product->id }})"
                            @disabled(! $stocked)
                            class="group relative flex flex-col overflow-hidden rounded-xl border bg-white text-left shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition duration-150 active:scale-[0.98] hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm {{ $inCart ? 'border-primary ring-2 ring-primary/20' : 'border-zinc-200 hover:border-primary' }}">
                            <div class="relative aspect-[5/3] w-full overflow-hidden">
                                @if ($product->featured_image)
                                    <img src="{{ $product->featured_image }}" alt="" loading="lazy" decoding="async" class="size-full object-cover transition duration-300 group-hover:scale-105">
                                @else
                                    {{-- No product photo: the site's default logo stands in. --}}
                                    <div class="flex size-full items-center justify-center bg-zinc-50 p-6">
                                        <img src="{{ $defaultLogo }}" alt="" loading="lazy" decoding="async" class="max-h-full max-w-[60%] object-contain opacity-60">
                                    </div>
                                @endif

                                @if ($off)
                                    <span class="absolute left-2 top-2 rounded-md bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white shadow">-{{ $off }}%</span>
                                @endif
                                @if ($inCart)
                                    <span class="absolute right-2 top-2 flex min-w-6 items-center justify-center rounded-full bg-primary px-1.5 py-0.5 text-xs font-bold text-white shadow">{{ $inCart }}</span>
                                @endif
                                @if ($stocked && ! $product->hasVisibleVariations() && $product->product_type !== 'digital')
                                    <span class="absolute bottom-2 left-2 rounded-md px-1.5 py-0.5 text-[10px] font-semibold shadow {{ $product->stock_status !== 'in' ? 'bg-amber-500 text-white' : 'bg-white/90 text-zinc-600' }}">{{ (int) $product->quantity }} left</span>
                                @endif
                                @unless ($stocked)
                                    <span class="absolute inset-x-0 bottom-0 bg-rose-600/90 py-0.5 text-center text-[10px] font-semibold uppercase tracking-wide text-white">Out of stock</span>
                                @endunless
                            </div>
                            <div class="flex flex-1 flex-col gap-1.5 p-3">
                                <span class="line-clamp-2 min-h-[2.4rem] text-[13px] font-semibold leading-snug text-zinc-800">{{ $name }}</span>
                                @if ($product->sku)<span class="-mt-1 truncate text-[10px] font-medium uppercase tracking-wide text-zinc-400">{{ $product->sku }}</span>@endif
                                <div class="mt-auto flex items-center justify-between gap-2">
                                    <span class="flex items-baseline gap-1.5">
                                        @if ($sale !== null)
                                            <span class="text-base font-bold tabular-nums text-rose-600">{{ number_format($sale, 2) }}</span>
                                            <span class="text-[11px] tabular-nums text-zinc-400 line-through">{{ number_format((float) $product->price, 2) }}</span>
                                        @else
                                            <span class="text-base font-bold tabular-nums text-zinc-900">{{ number_format((float) $product->price, 2) }}</span>
                                        @endif
                                    </span>
                                    @if ($stocked && $product->hasVisibleVariations())
                                        <span class="rounded-md bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold text-primary">Options</span>
                                    @elseif ($stocked)
                                        <span class="flex size-7 items-center justify-center rounded-full bg-primary/10 text-primary transition group-hover:bg-primary group-hover:text-white"><flux:icon.plus class="size-4" /></span>
                                    @endif
                                </div>
                            </div>
                        </button>
                    @empty
                        <p class="col-span-full py-20 text-center text-sm text-zinc-500">No products found.</p>
                    @endforelse
                </div>

                @if ($hasMore)
                    <div class="pt-4 text-center">
                        <flux:button size="sm" variant="outline" wire:click="loadMore">Load more</flux:button>
                    </div>
                @endif
            </div>
        </section>

        {{-- ───────── Cart ───────── --}}
        <aside id="pos-cart" class="flex w-full shrink-0 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm ring-1 ring-zinc-900/[0.03] lg:w-[360px] xl:w-[400px] 2xl:w-[440px]">

            @if ($lastOrder)
                @php
                    $paid = $lastOrder->payment_status === 'paid';
                    $cur = $lastOrder->currency;
                @endphp
                {{-- Receipt --}}
                <div class="flex shrink-0 flex-col items-center gap-1 bg-gradient-to-b from-emerald-50 to-white px-6 pb-5 pt-7 text-center">
                    <span class="flex size-14 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/30"><flux:icon.check class="size-8" /></span>
                    <p class="mt-3 text-lg font-semibold text-zinc-900">Sale complete</p>
                    <p class="text-3xl font-bold tabular-nums text-zinc-900">{{ number_format((float) $lastOrder->total, 2) }} <span class="text-sm font-semibold text-zinc-400">{{ $cur }}</span></p>
                    <span class="mt-1 inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $paid ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-amber-600/20' }}">
                        {{ $paid ? 'Paid' : 'Payment pending' }}
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto px-6 pb-2 text-sm">
                    <dl class="space-y-1.5 border-y border-dashed border-zinc-300 py-3 text-[13px]">
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Order</dt><dd class="font-mono font-medium text-zinc-900">{{ $lastOrder->order_number }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Date</dt><dd class="text-zinc-900">{{ $lastOrder->created_at->toDisplay() }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Customer</dt><dd class="truncate text-zinc-900">{{ $lastOrder->customer_name }}</dd></div>
                        @if ($lastOrder->cashier)
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500">Cashier</dt><dd class="truncate text-zinc-900">{{ $lastOrder->cashier->name }}</dd></div>
                        @endif
                        @foreach ($lastOrder->paymentParts() as $part)
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500">{{ $loop->first ? 'Payment' : '' }}</dt><dd class="text-zinc-900">{{ $part['method'] === 'cod' ? 'Cash' : \App\Support\PaymentMethods::label($part['method']) }}@if ($lastOrder->payment_breakdown) · {{ number_format($part['amount'], 2) }}@endif</dd></div>
                        @endforeach
                    </dl>

                    <ul class="space-y-2 py-3">
                        @foreach ($lastOrder->items as $item)
                            <li class="flex items-start justify-between gap-3 text-[13px]">
                                <span class="min-w-0">
                                    <span class="block truncate text-zinc-900">{{ $item->item_name }}</span>
                                    <span class="text-[11px] text-zinc-500">
                                        {{ $item->quantity }} × {{ number_format((float) $item->unit_price, 2) }}
                                        @if ($item->variations) · {{ collect($item->variations)->implode(', ') }}@endif
                                    </span>
                                </span>
                                <span class="shrink-0 font-medium tabular-nums text-zinc-900">{{ number_format((float) $item->line_total, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="space-y-1.5 border-t border-dashed border-zinc-300 py-3 text-[13px]">
                        <div class="flex justify-between"><dt class="text-zinc-500">Subtotal</dt><dd class="tabular-nums">{{ number_format((float) $lastOrder->subtotal, 2) }}</dd></div>
                        @if ((float) $lastOrder->discount > 0)
                            <div class="flex justify-between"><dt class="text-zinc-500">Discount</dt><dd class="tabular-nums text-emerald-600">&minus; {{ number_format((float) $lastOrder->discount, 2) }}</dd></div>
                        @endif
                        @if ((float) $lastOrder->vat_amount > 0)
                            <div class="flex justify-between"><dt class="text-zinc-500">{{ \App\Models\Setting::vatLabel() }}</dt><dd class="tabular-nums">{{ number_format((float) $lastOrder->vat_amount, 2) }}</dd></div>
                        @endif
                        @if ((float) $lastOrder->extra_charge > 0)
                            <div class="flex justify-between"><dt class="text-zinc-500">Extra charge</dt><dd class="tabular-nums">{{ number_format((float) $lastOrder->extra_charge, 2) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-zinc-200 pt-2 text-base font-bold text-zinc-900"><dt>Total</dt><dd class="tabular-nums">{{ number_format((float) $lastOrder->total, 2) }}</dd></div>
                        @if ($lastTendered !== null)
                            <div class="flex justify-between text-zinc-500"><dt>Cash received</dt><dd class="tabular-nums">{{ number_format($lastTendered, 2) }}</dd></div>
                            @if ($lastChange >= 0)
                                <div class="flex justify-between font-semibold text-emerald-600"><dt>Change given</dt><dd class="tabular-nums">{{ number_format($lastChange, 2) }}</dd></div>
                            @else
                                <div class="flex justify-between font-semibold text-rose-600"><dt>Still due</dt><dd class="tabular-nums">{{ number_format(abs($lastChange), 2) }}</dd></div>
                            @endif
                        @endif
                    </dl>
                </div>

                <div class="grid shrink-0 grid-cols-2 gap-2 border-t border-zinc-200 bg-zinc-50/70 p-4">
                    <flux:button variant="outline" icon="printer" class="col-span-2 !h-10" href="{{ route('admin.orders.receipt', array_filter(['order' => $lastOrder, 'received' => $lastTendered])) }}" target="_blank">Print receipt (80mm)</flux:button>
                    @if ($seesOrders)
                    <flux:button variant="outline" icon="document-text" class="!h-8" href="{{ route('admin.orders.invoice', $lastOrder) }}" target="_blank">Invoice</flux:button>
                    <flux:button variant="outline" icon="eye" class="!h-8" href="{{ route('admin.orders.show', $lastOrder->id) }}" wire:navigate>View order</flux:button>
                    @endif
                    <flux:button variant="primary" icon="plus" wire:click="newSale" class="col-span-2 !h-11 text-base">New sale</flux:button>
                </div>
            @else
                {{-- Header --}}
                <div class="flex shrink-0 items-center justify-between bg-zinc-900 px-4 py-2.5 text-white">
                    <h3 class="flex items-center gap-2 text-sm font-semibold">
                        <flux:icon.shopping-cart class="size-4 text-white/70" /> Current sale
                        <span class="rounded-full bg-white/15 px-2 py-0.5 text-xs font-semibold tabular-nums">{{ $lines->sum('quantity') }}</span>
                    </h3>
                    @if ($lines->isNotEmpty())
                        <div class="flex items-center gap-1.5">
                            <button type="button" wire:click="holdSale" title="Park this sale (F6)" class="rounded-md px-2.5 py-1 text-xs font-medium text-white/80 transition hover:bg-white/10 hover:text-white">Hold</button>
                            <button type="button" wire:click="clearCart" wire:confirm="Clear the cart?" class="rounded-md px-2.5 py-1 text-xs font-medium text-rose-300 transition hover:bg-rose-500/20 hover:text-rose-200">Clear all</button>
                        </div>
                    @endif
                </div>

                @unless ($shift)
                    <button type="button" wire:click="$set('showShift', true)" class="flex shrink-0 items-center justify-between gap-3 border-b border-amber-300 bg-amber-50 px-4 py-1.5 text-left text-xs text-amber-800">
                        <span class="truncate" title="Cash from this sale will not be counted in a shift.">Register is closed: cash will not be counted.</span>
                        <span class="shrink-0 font-semibold">Open</span>
                    </button>
                @endunless

                {{-- Lines (the only part that grows) --}}
                <div class="min-h-[110px] flex-1 divide-y divide-zinc-100 overflow-y-auto">
                    @forelse ($lines as $line)
                        <div wire:key="l-{{ $line['key'] }}" x-data="{ disc: {{ ((float) ($line['discount'] ?? 0)) > 0 ? 'true' : 'false' }} }" class="px-4 py-2 transition hover:bg-zinc-50/70">
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 truncate text-[13px] font-semibold text-zinc-900" title="{{ $line['name'] }}">{{ $line['name'] }}</p>
                                <div class="shrink-0 text-right text-sm font-bold tabular-nums text-zinc-900">
                                    @if ($line['line_discount'] > 0)<span class="mr-1 text-[11px] font-normal text-zinc-400 line-through">{{ number_format($line['total'], 2) }}</span>@endif{{ number_format($line['total'] - $line['line_discount'], 2) }}
                                </div>
                            </div>
                            @if ($line['attributes'])
                                <p class="truncate text-[11px] text-primary">{{ collect($line['attributes'])->map(fn ($v, $k) => "$k: $v")->implode(' · ') }}</p>
                            @endif
                            <div class="mt-1 flex items-center gap-2">
                                <p class="flex min-w-0 flex-1 items-center gap-2 text-[11px] tabular-nums text-zinc-500">
                                    <span>{{ number_format($line['price'], 2) }}</span>
                                    <button type="button" x-show="! disc" x-on:click="disc = true; $nextTick(() => $refs.d.focus())" class="font-medium text-primary hover:underline">+ Discount</button>
                                    <input x-show="disc" x-cloak x-ref="d" type="number" min="0" step="0.01" wire:model.live.debounce.400ms="cart.{{ $line['index'] }}.discount" placeholder="Discount" aria-label="Discount on {{ $line['name'] }}"
                                        class="h-8 w-20 rounded-lg border border-zinc-200 bg-white px-2 text-right text-xs tabular-nums text-zinc-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                </p>
                                <div class="flex shrink-0 items-center overflow-hidden rounded-lg border border-zinc-200 bg-white">
                                    <button type="button" wire:click="decrement('{{ $line['key'] }}')" class="flex size-8 items-center justify-center text-lg text-zinc-600 hover:bg-zinc-100 active:bg-zinc-200" aria-label="Less">−</button>
                                    <input type="number" min="1" step="1" inputmode="numeric" value="{{ $line['quantity'] }}" wire:key="q-{{ $line['key'] }}-{{ $line['quantity'] }}" aria-label="Quantity of {{ $line['name'] }}"
                                        x-on:focus="$event.target.select()" x-on:keydown.enter="$event.target.blur()"
                                        x-on:change="const box = $event.target; $wire.setQuantity('{{ $line['key'] }}', box.value).then(q => box.value = q)"
                                        class="h-8 w-10 border-0 bg-transparent p-0 text-center text-sm font-semibold tabular-nums focus:outline-none focus:ring-0">
                                    <button type="button" wire:click="increment('{{ $line['key'] }}')" class="flex size-8 items-center justify-center text-lg text-zinc-600 hover:bg-zinc-100 active:bg-zinc-200" aria-label="More">+</button>
                                </div>
                                <button type="button" wire:click="removeLine('{{ $line['key'] }}')" class="flex size-8 shrink-0 items-center justify-center rounded-lg text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600" aria-label="Remove {{ $line['name'] }}"><flux:icon.trash class="size-4" /></button>
                            </div>
                        </div>
                    @empty
                        <div class="flex h-full flex-col items-center justify-center gap-2 px-4 py-10 text-center text-zinc-400">
                            <span class="flex size-16 items-center justify-center rounded-full bg-zinc-100"><flux:icon.shopping-bag class="size-8" /></span>
                            <p class="text-sm font-medium text-zinc-500">Cart is empty</p>
                            <p class="text-xs">Tap a product or scan a barcode to start a sale.</p>
                        </div>
                    @endforelse
                </div>
                @error('cart')<p class="shrink-0 bg-rose-50 px-4 py-2 text-xs text-rose-700">{{ $message }}</p>@enderror

                {{-- Footer: never scrolls away --}}
                <div class="flex min-h-0 flex-col border-t border-zinc-200 bg-zinc-50/70 lg:max-h-[75%]" x-data="{ cust: false, adj: {{ ($discount !== '' || $extraCharge !== '' || $coupon !== '') ? 'true' : 'false' }} }">
                    <div class="min-h-0 flex-1 overflow-y-auto pb-2">

                    <div class="flex gap-2 border-b border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-600">
                        <button type="button" x-on:click="cust = ! cust; adj = false" class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-zinc-200 py-1.5 transition hover:bg-zinc-50" x-bind:class="cust && '!border-primary !bg-primary/10 !text-primary'">
                            <flux:icon.user class="size-4" />
                            <span class="max-w-[110px] truncate">{{ trim($customerName) ?: 'Walk-in customer' }}</span>
                        </button>
                        <button type="button" x-on:click="adj = ! adj; cust = false" class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-zinc-200 py-1.5 transition hover:bg-zinc-50" x-bind:class="adj && '!border-primary !bg-primary/10 !text-primary'">
                            <flux:icon.receipt-percent class="size-4" />
                            Discount / charge
                            @if ((float) $discount > 0 || (float) $extraCharge > 0 || $coupon !== '')
                                <span class="size-1.5 rounded-full bg-primary"></span>
                            @endif
                        </button>
                    </div>

                    <div x-show="cust" x-cloak class="space-y-2 border-b border-zinc-200 bg-white px-4 py-3">
                        <div class="relative">
                            <flux:input wire:model.live.debounce.300ms="customerLookup" wire:keydown.enter="findCustomer" icon="magnifying-glass" placeholder="Customer ID (USR-…), phone, name or email" />
                            <flux:error name="customerLookup" />
                            @if ($customerMatches->isNotEmpty() || $userMatches->isNotEmpty())
                                <ul class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-lg border border-zinc-200 bg-white shadow-lg">
                                    @foreach ($userMatches as $u)
                                        <li wire:key="um-{{ $u->id }}">
                                            <button type="button" wire:click="pickUser({{ $u->id }})" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-primary/10">
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium text-zinc-900">{{ $u->name }}</span>
                                                    <span class="block truncate text-[11px] text-zinc-500">{{ $u->email }}@if ($userPhones->get($u->id)) · {{ $userPhones->get($u->id) }}@endif</span>
                                                </span>
                                                <span class="shrink-0 rounded-md bg-primary/10 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-primary">{{ $u->code }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                    @foreach ($customerMatches as $m)
                                        <li wire:key="cm-{{ $m->id }}">
                                            <button type="button" wire:click="pickCustomer({{ $m->id }})" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-primary/10">
                                                <span class="truncate font-medium text-zinc-900">{{ $m->customer_name }}</span>
                                                <span class="shrink-0 font-mono text-xs text-zinc-500">{{ $m->customer_phone }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        @if ($customerCode !== '')
                            <div class="flex items-center justify-between rounded-lg bg-primary/10 px-3 py-1.5 text-xs text-primary">
                                <span>Customer ID <span class="font-mono font-semibold">{{ $customerCode }}</span> · details filled in</span>
                                <button type="button" wire:click="$set('customerCode', '')" class="font-semibold hover:underline" aria-label="Dismiss">✕</button>
                            </div>
                        @endif
                        <div class="grid grid-cols-2 gap-2">
                            <flux:input wire:model.live.debounce.400ms="customerName" placeholder="Name" />
                            <flux:input wire:model="customerPhone" placeholder="Phone" />
                        </div>
                        <flux:input type="email" wire:model="customerEmail" placeholder="Email (for invoice / account)" />
                        <flux:error name="customerEmail" />
                        <p class="text-[11px] leading-snug {{ trim($customerEmail) !== '' ? 'text-primary' : 'text-zinc-400' }}">
                            @if (trim($customerEmail) !== '')
                                A customer account is created (or matched) from this name &amp; email, and the order is added to it.
                            @else
                                Add an email to create a customer account; leave blank for a walk-in sale.
                            @endif
                        </p>
                        <flux:input wire:model="notes" placeholder="Note (optional)" />
                    </div>

                    <div x-show="adj" x-cloak class="space-y-2.5 border-b border-zinc-200 bg-white px-4 py-3">
                        {{-- Discount: amount or percent, with quick percent presets --}}
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-zinc-500">Discount</span>
                                <div class="inline-flex overflow-hidden rounded-md border border-zinc-200 text-[11px] font-semibold">
                                    <button type="button" wire:click="$set('discountType', 'amount')" class="px-2.5 py-0.5 transition {{ $discountType === 'amount' ? 'bg-primary text-white' : 'bg-white text-zinc-600 hover:bg-zinc-50' }}">Amount</button>
                                    <button type="button" wire:click="$set('discountType', 'percent')" class="border-l border-zinc-200 px-2.5 py-0.5 transition {{ $discountType === 'percent' ? 'bg-primary text-white' : 'bg-white text-zinc-600 hover:bg-zinc-50' }}">%</button>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <input type="number" min="0" step="0.01" wire:model.live.debounce.300ms="discount" placeholder="{{ $discountType === 'percent' ? '0 %' : '0.00' }}"
                                    class="h-9 min-w-0 flex-1 rounded-lg border border-zinc-200 bg-white px-3 text-sm tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                @foreach ([5, 10, 15, 20] as $pct)
                                    <button type="button" wire:click="applyPercent({{ $pct }})"
                                        class="h-9 shrink-0 rounded-lg border px-2 text-xs font-semibold transition {{ $discountType === 'percent' && (float) $discount === (float) $pct ? 'border-primary bg-primary/10 text-primary' : 'border-zinc-200 bg-white text-zinc-600 hover:border-primary' }}">{{ $pct }}%</button>
                                @endforeach
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="block">
                                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-zinc-500">Coupon</span>
                                <input type="text" wire:model.live.debounce.500ms="coupon" placeholder="Code" class="h-9 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm uppercase focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-zinc-500">Extra charge</span>
                                <input type="number" min="0" step="0.01" wire:model.live.debounce.300ms="extraCharge" placeholder="0.00" class="h-9 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            </label>
                        </div>
                        @if ($totals['coupon_error'])
                            <p class="text-xs text-rose-600">{{ $totals['coupon_error'] }}</p>
                        @elseif ($totals['coupon'] > 0)
                            <p class="text-xs text-emerald-600">Coupon takes off {{ number_format($totals['coupon'], 2) }}</p>
                        @endif
                        @if ((float) $discount > 0 || (float) $extraCharge > 0 || $coupon !== '')
                            <button type="button" wire:click="clearAdjustments" class="text-xs font-medium text-rose-600 hover:underline">Clear discount &amp; charge</button>
                        @endif
                    </div>

                    {{-- Payment method: tap, not a dropdown --}}
                    <div class="flex items-center justify-between px-4 pt-2">
                        <flux:checkbox wire:model.live="markPaid" label="Paid now" />
                        @if (count($paymentMethods) > 1 && $lines->isNotEmpty())
                            <button type="button" wire:click="toggleSplit" class="text-xs font-medium text-primary hover:underline">{{ $splits === [] ? 'Split payment' : 'Single method' }}</button>
                        @endif
                    </div>
                    @if ($splits === [])
                        <div class="grid grid-cols-3 gap-1.5 px-4 pt-1.5">
                            @foreach ($paymentMethods as $key => $label)
                                <button type="button" wire:key="pm-{{ $key }}" title="{{ $label }}" wire:click="$set('paymentMethod', '{{ $key }}')"
                                    class="h-9 truncate rounded-lg border px-2 text-[13px] font-medium transition {{ $paymentMethod === $key ? 'border-primary bg-primary text-white shadow-sm shadow-primary/20' : 'border-zinc-200 bg-white text-zinc-700 shadow-sm hover:border-primary' }}">{{ $key === 'cod' ? 'Cash' : trim(preg_replace("/\s*\(.*\)/", "", $label)) }}</button>
                            @endforeach
                        </div>
                    @else
                        <div class="space-y-1.5 px-4 pt-2">
                            @foreach ($splits as $i => $split)
                                <div class="flex items-center gap-2" wire:key="split-{{ $i }}">
                                    <select wire:model.live="splits.{{ $i }}.method" class="h-8 flex-1 rounded-lg border border-zinc-200 bg-white px-2 text-sm">
                                        @foreach ($paymentMethods as $key => $label)
                                            <option value="{{ $key }}">{{ $key === 'cod' ? 'Cash' : $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" min="0" step="0.01" wire:model.live.debounce.300ms="splits.{{ $i }}.amount" placeholder="Amount"
                                        class="h-8 w-28 rounded-lg border border-zinc-200 px-2 text-right text-sm tabular-nums focus:border-primary focus:outline-none">
                                    <button type="button" wire:click="fillSplit({{ $i }})" class="text-[11px] font-medium text-primary hover:underline" title="Put the remaining amount here">Rest</button>
                                    <button type="button" wire:click="removeSplit({{ $i }})" class="text-zinc-300 hover:text-rose-600" aria-label="Remove"><flux:icon.x-mark class="size-4" /></button>
                                </div>
                                @if (\App\Support\PaymentMethods::isManual($split['method'] ?? null))
                                    @php $done = trim((string) ($split['trx_id'] ?? '')) !== '' && trim((string) ($split['payer_number'] ?? '')) !== ''; @endphp
                                    <button type="button" wire:key="split-manual-{{ $i }}" wire:click="openManual('{{ $i }}')"
                                        class="flex w-full items-center justify-between rounded-lg border px-3 py-1.5 text-left text-xs {{ $done ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-300 bg-amber-50 text-amber-800' }}">
                                        <span class="truncate">{{ $done ? 'Sender '.$split['payer_number'].' · TrxID '.strtoupper($split['trx_id']) : 'Sender number & TrxID needed' }}</span>
                                        <span class="ml-2 shrink-0 font-semibold">{{ $done ? 'Edit' : 'Add' }}</span>
                                    </button>
                                @endif
                            @endforeach
                            @php $splitPaid = round(collect($splits)->sum(fn ($s) => (float) ($s['amount'] ?: 0)), 2); $splitLeft = round($totals['total'] - $splitPaid, 2); @endphp
                            <div class="flex items-center justify-between text-xs">
                                <button type="button" wire:click="addSplit" class="font-medium text-primary hover:underline">+ Add method</button>
                                <span class="{{ abs($splitLeft) < 0.01 ? 'text-emerald-600' : 'text-rose-600' }} font-medium tabular-nums">{{ abs($splitLeft) < 0.01 ? 'Fully covered' : ($splitLeft > 0 ? 'Still to assign: ' : 'Over by: ').number_format(abs($splitLeft), 2) }}</span>
                            </div>
                        </div>
                    @endif
                    <flux:error name="paymentMethod" class="px-4 pt-1" />

                    {{-- Send Money: who sent it and the TrxID are required (asked for in a modal) --}}
                    @if ($splits === [] && \App\Support\PaymentMethods::isManual($paymentMethod))
                        @php $done = trim($payerNumber) !== '' && trim($trxId) !== ''; @endphp
                        <div class="px-4 pt-2" wire:key="manual-single">
                            <button type="button" wire:click="openManual('single')"
                                class="flex w-full items-center justify-between rounded-lg border px-3 py-2 text-left text-sm {{ $done ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-300 bg-amber-50 text-amber-800' }}">
                                <span class="truncate">{{ $done ? 'Sender '.$payerNumber.' · TrxID '.strtoupper($trxId) : 'Sender number & TrxID needed' }}</span>
                                <span class="ml-2 shrink-0 font-semibold">{{ $done ? 'Edit' : 'Add' }}</span>
                            </button>
                        </div>
                    @endif

                    {{-- Cash tendered + quick amounts --}}
                    @if ($takesCash)
                    <div class="px-4 pt-2">
                        <div class="flex items-center gap-1.5">
                            <flux:input type="number" min="0" step="0.01" wire:model.live.debounce.250ms="received" placeholder="Cash received" class="flex-1" />
                            @if ($lines->isNotEmpty())
                                @php
                                    $t = $totals['cash_due'];
                                    $quick = collect([$t, ceil($t / 100) * 100, ceil($t / 500) * 500, ceil($t / 1000) * 1000])->map(fn ($v) => round($v, 2))->unique()->filter(fn ($v) => $v > 0)->take(4);
                                @endphp
                                @foreach ($quick as $q)
                                    <button type="button" wire:click="setReceived('{{ $q }}')" class="flex h-8 items-center rounded-md border border-zinc-200 bg-white px-2.5 text-[13px] font-medium tabular-nums text-zinc-700 hover:border-primary hover:text-primary">{{ $q == $t ? 'Exact' : number_format($q, 0) }}</button>
                                @endforeach
                            @endif
                        </div>
                    </div>
                    @endif

                    </div>

                    {{-- Pay block: always visible, only the panels above it scroll --}}
                    <div class="shrink-0 space-y-1.5 border-t border-zinc-200 bg-white px-4 py-2">
                        {{-- The same figures the order is written with, before the customer pays. --}}
                        <div class="space-y-0.5 text-[13px]">
                            @if ($totals['discount'] > 0 || $totals['vat'] > 0 || $totals['charge'] > 0)
                                <div class="flex justify-between text-zinc-500"><span>Subtotal</span><span class="tabular-nums">{{ number_format($totals['subtotal'], 2) }}</span></div>
                            @endif
                            @if ($totals['discount'] > 0)
                                <div class="flex justify-between text-emerald-600"><span>Discount</span><span class="tabular-nums">&minus; {{ number_format($totals['discount'], 2) }}</span></div>
                            @endif
                            @if ($totals['vat'] > 0)
                                <div class="flex justify-between text-zinc-500"><span>{{ \App\Models\Setting::vatLabel() }} ({{ rtrim(rtrim(number_format(\App\Models\Setting::vatRate(), 2), '0'), '.') }}%)</span><span class="tabular-nums">{{ number_format($totals['vat'], 2) }}</span></div>
                            @endif
                            @if ($totals['charge'] > 0)
                                <div class="flex justify-between text-zinc-500"><span>Extra charge</span><span class="tabular-nums">{{ number_format($totals['charge'], 2) }}</span></div>
                            @endif
                            <div class="flex items-baseline justify-between font-bold text-zinc-900"><span>Total</span><span class="text-lg tabular-nums">{{ number_format($totals['total'], 2) }}</span></div>
                            @if ($takesCash && $received !== '' && $lines->isNotEmpty())
                                <div class="flex justify-between font-semibold {{ $totals['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}"><span>{{ $totals['change'] >= 0 ? 'Change to give' : 'Still due' }}</span><span class="tabular-nums">{{ number_format(abs($totals['change']), 2) }}</span></div>
                            @endif
                        </div>
                        <flux:button variant="primary" class="w-full !h-11 px-4 text-sm font-semibold" icon="check" data-pos-place wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" :disabled="$lines->isEmpty()">
                            {{ $markPaid ? 'Complete sale' : 'Save as unpaid sale' }} <span class="ml-1 text-[10px] font-normal opacity-70">F4</span>
                        </flux:button>
                    </div>
                </div>
            @endif
        </aside>
    </div>

    {{-- On a phone the cart sits below the products: one tap to reach it. --}}
    @if ($lines->isNotEmpty() && ! $lastOrder)
        <button type="button" x-on:click="document.getElementById('pos-cart').scrollIntoView({ behavior: 'smooth' })"
            class="fixed bottom-4 left-4 z-30 flex h-11 items-center gap-2 rounded-xl bg-zinc-900 px-4 text-sm font-semibold text-white shadow-xl lg:hidden">
            <flux:icon.shopping-cart class="size-4" /> {{ $lines->sum('quantity') }} · {{ number_format($totals['total'], 2) }}
        </button>
    @endif

    {{-- Option picker for products with variations --}}
    @if ($picking)
        <div data-pos-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="closePicker">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-zinc-900">{{ $picking->getTranslation('name', 'en', false) }}</h3>
                    <button type="button" wire:click="closePicker" class="text-zinc-400 hover:text-zinc-700" aria-label="Close"><flux:icon.x-mark class="size-5" /></button>
                </div>
                <div class="max-h-[360px] space-y-2 overflow-y-auto">
                    @foreach ($picking->visibleVariations() as $i => $row)
                        @php
                            $attrs = array_map('strval', $row['attributes'] ?? []);
                            $ok = $picking->variationInStock($attrs);
                            $vSale = $picking->effectiveDiscount($attrs);
                        @endphp
                        <button type="button" wire:click="chooseVariation({{ $i }})" @disabled(! $ok)
                            class="flex w-full items-center justify-between gap-3 rounded-lg border border-zinc-200 px-4 py-2.5 text-left text-sm hover:border-primary disabled:cursor-not-allowed disabled:opacity-50">
                            <span class="min-w-0">
                                <span class="flex flex-wrap gap-1.5">
                                    @foreach ($attrs as $k => $v)
                                        <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700"><span class="text-zinc-400">{{ $k }}:</span> <span class="font-medium">{{ $v }}</span></span>
                                    @endforeach
                                </span>
                                <span class="mt-1 block text-[11px] {{ $ok ? 'text-zinc-400' : 'text-rose-600' }}">
                                    {{ $ok ? (int) ($row['quantity'] ?? 0).' in stock' : 'Out of stock' }}@if (! empty($row['sku'])) · {{ $row['sku'] }}@endif
                                </span>
                            </span>
                            <span class="shrink-0 text-right">
                                <span class="block font-semibold tabular-nums {{ $vSale !== null ? 'text-rose-600' : '' }}">{{ number_format($vSale ?? $picking->variationPrice($attrs), 2) }}</span>
                                @if ($vSale !== null)<span class="block text-[11px] tabular-nums text-zinc-400 line-through">{{ number_format($picking->variationPrice($attrs), 2) }}</span>@endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ───────── Send Money details ───────── --}}
    @if ($manualTarget !== null)
        @php
            $mSingle = $manualTarget === 'single';
            $mMethod = $mSingle ? $paymentMethod : ($splits[(int) $manualTarget]['method'] ?? '');
            $mAccount = \App\Support\PaymentMethods::manualAccount((string) $mMethod);
            $mPayer = $mSingle ? 'payerNumber' : 'splits.'.$manualTarget.'.payer_number';
            $mTrx = $mSingle ? 'trxId' : 'splits.'.$manualTarget.'.trx_id';
        @endphp
        <div data-pos-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="closeManual" wire:key="manual-modal">
            <form wire:submit="saveManual" class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-zinc-900">{{ $paymentMethods[$mMethod] ?? 'Send Money' }} — payment details</h3>
                    <button type="button" wire:click="closeManual" class="text-zinc-400 hover:text-zinc-700" aria-label="Close"><flux:icon.x-mark class="size-5" /></button>
                </div>
                @if ($mAccount['number'] !== '')
                    <p class="mb-3 rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-600">Customer sends to <span class="font-semibold tabular-nums text-zinc-900">{{ $mAccount['number'] }}</span>@if ($mAccount['type'] !== '') ({{ $mAccount['type'] }})@endif</p>
                @endif
                <div class="space-y-3">
                    <flux:field>
                        <flux:label>Sender number</flux:label>
                        <flux:input wire:model="{{ $mPayer }}" placeholder="01XXXXXXXXX" autofocus />
                        <flux:error name="{{ $mPayer }}" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Transaction ID (TrxID)</flux:label>
                        <flux:input wire:model="{{ $mTrx }}" placeholder="8N7A6D5EE7" class="uppercase" />
                        <flux:error name="{{ $mTrx }}" />
                    </flux:field>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <flux:button type="button" variant="ghost" wire:click="closeManual">Cancel</flux:button>
                    <flux:button type="submit" variant="primary">Save details</flux:button>
                </div>
            </form>
        </div>
    @endif

    {{-- ───────── Held sales ───────── --}}
    @if ($showHeld)
        <div data-pos-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="$set('showHeld', false)">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-zinc-900">Held sales</h3>
                    <button type="button" wire:click="$set('showHeld', false)" class="text-zinc-400 hover:text-zinc-700" aria-label="Close"><flux:icon.x-mark class="size-5" /></button>
                </div>
                @if ($lines->isNotEmpty())
                    <div class="mb-3 flex gap-2">
                        <flux:input wire:model="holdLabel" placeholder="Label for the current sale (optional)" class="flex-1" />
                        <flux:button size="sm" variant="outline" wire:click="holdSale">Hold current</flux:button>
                    </div>
                @endif
                <div class="max-h-[360px] space-y-2 overflow-y-auto">
                    @forelse ($heldSales as $held)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 px-4 py-2.5 text-sm" wire:key="held-{{ $held->id }}">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-zinc-900">{{ $held->label ?: 'Sale #'.$held->id }}</p>
                                <p class="text-[11px] text-zinc-500">{{ collect($held->cart)->sum('quantity') }} items · {{ $held->created_at->diffForHumans() }} · {{ $held->user?->name }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <button type="button" wire:click="resumeHeld({{ $held->id }})" class="text-xs font-semibold text-primary hover:underline">Resume</button>
                                <button type="button" wire:click="deleteHeld({{ $held->id }})" wire:confirm="Discard this held sale?" class="text-zinc-300 hover:text-rose-600" aria-label="Discard"><flux:icon.trash class="size-4" /></button>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-zinc-400">No sales on hold.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- ───────── Recent sales ───────── --}}
    @if ($showRecent)
        <div data-pos-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="$set('showRecent', false)">
            <div class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-zinc-900">Recent sales</h3>
                    <button type="button" wire:click="$set('showRecent', false)" class="text-zinc-400 hover:text-zinc-700" aria-label="Close"><flux:icon.x-mark class="size-5" /></button>
                </div>
                <ul class="max-h-[420px] divide-y divide-zinc-100 overflow-y-auto">
                    @forelse ($recentSales as $sale)
                        <li class="flex items-center justify-between gap-3 py-2 text-[13px]" wire:key="recent-{{ $sale->id }}">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-zinc-900">{{ $sale->order_number }} · {{ $sale->customer_name }}</span>
                                <span class="block truncate text-[11px] text-zinc-500">{{ $sale->created_at->toDisplay() }} · {{ (int) $sale->items_sum_quantity }} items · {{ $sale->status === 'cancelled' ? 'Cancelled' : ucfirst($sale->payment_status === 'pending' ? 'unpaid' : $sale->payment_status) }}@if ($sale->refundedTotal() > 0 && $sale->payment_status === 'paid') · {{ number_format($sale->refundedTotal(), 2) }} returned @endif</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-3">
                                <span class="font-bold tabular-nums text-zinc-900">{{ number_format((float) $sale->total, 2) }}</span>
                                <a href="{{ route('admin.orders.receipt', $sale) }}" target="_blank" class="text-xs font-semibold text-primary hover:underline">Receipt</a>
                                @if ($mayRefund && $sale->payment_status === 'paid' && $sale->status !== 'cancelled')
                                    <button type="button" wire:click="returnSale('{{ $sale->order_number }}')" class="text-xs font-semibold text-rose-600 hover:underline">Return</button>
                                @endif
                            </span>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-zinc-400">No sales yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    {{-- ───────── Cash register / shift ───────── --}}
    @if ($showShift)
        <div data-pos-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="$set('showShift', false)">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-zinc-900">Cash register</h3>
                    <button type="button" wire:click="$set('showShift', false)" class="text-zinc-400 hover:text-zinc-700" aria-label="Close"><flux:icon.x-mark class="size-5" /></button>
                </div>

                @if ($shift && $shiftSummary)
                    <p class="mb-3 text-xs text-zinc-500">Open since {{ $shift->opened_at->toDisplay() }} · opening cash {{ number_format((float) $shift->opening_cash, 2) }}</p>
                    <dl class="space-y-1.5 rounded-lg bg-zinc-50 p-3 text-[13px]">
                        <div class="flex justify-between"><dt class="text-zinc-500">Sales ({{ $shiftSummary['orders'] }})</dt><dd class="tabular-nums">{{ number_format($shiftSummary['sales'], 2) }}</dd></div>
                        @foreach ($shiftSummary['by_method'] as $method => $amount)
                            <div class="flex justify-between pl-3 text-zinc-500"><dt>{{ $method === 'cod' ? 'Cash' : \App\Support\PaymentMethods::label($method) }}</dt><dd class="tabular-nums">{{ number_format($amount, 2) }}</dd></div>
                        @endforeach
                        <div class="flex justify-between"><dt class="text-zinc-500">Refunds</dt><dd class="tabular-nums text-rose-600">&minus; {{ number_format($shiftSummary['refunds'], 2) }}</dd></div>
                        <div class="flex justify-between border-t border-zinc-200 pt-1.5 font-semibold"><dt>Cash that should be in the till</dt><dd class="tabular-nums">{{ number_format($shiftSummary['expected_cash'], 2) }}</dd></div>
                    </dl>
                    <div class="mt-3 space-y-2">
                        <flux:input type="number" min="0" step="0.01" wire:model="countedCash" placeholder="Cash counted in the till" />
                        <flux:error name="countedCash" />
                        <flux:input wire:model="shiftNote" placeholder="Note (optional)" />
                        <flux:button variant="primary" class="w-full !h-8" wire:click="closeShift" wire:confirm="Close the register?">Close register</flux:button>
                    </div>
                @elseif (! $shift)
                    <p class="mb-3 text-sm text-zinc-600">Count the cash in the till and open the register to start tracking this shift.</p>
                    <div class="space-y-2">
                        <flux:input type="number" min="0" step="0.01" wire:model="openingCash" placeholder="Opening cash" />
                        <flux:error name="openingCash" />
                        <flux:button variant="primary" class="w-full !h-8" wire:click="openShift">Open register</flux:button>
                    </div>
                @endif

                @if ($recentShifts->isNotEmpty())
                    <p class="mb-1 mt-4 text-xs font-semibold uppercase tracking-wide text-zinc-400">Recent shifts</p>
                    <ul class="divide-y divide-zinc-100 text-[13px]">
                        @foreach ($recentShifts as $past)
                            <li class="flex items-center justify-between gap-3 py-1.5">
                                <span class="truncate text-zinc-700">{{ $past->user?->name }} · {{ $past->closed_at->toDisplay() }}</span>
                                <a href="{{ route('admin.orders.pos.shift', $past) }}" target="_blank" class="shrink-0 text-xs font-medium text-primary hover:underline">Z-report</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif

    {{-- Z-report link right after closing --}}
    @if ($lastShiftId)
        <div class="fixed bottom-6 left-1/2 z-50 flex -translate-x-1/2 items-center gap-3 rounded-xl bg-zinc-900 px-4 py-3 text-sm text-white shadow-xl">
            Register closed.
            <a href="{{ route('admin.orders.pos.shift', $lastShiftId) }}" target="_blank" class="font-semibold text-white hover:underline">Open Z-report</a>
            <button type="button" wire:click="newSale" class="text-zinc-400 hover:text-white" aria-label="Dismiss"><flux:icon.x-mark class="size-4" /></button>
        </div>
    @endif

    {{-- ───────── Return / refund ───────── --}}
    @if ($showReturn && $mayRefund)
        <div data-pos-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="$set('showReturn', false)">
            <div class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-zinc-900">Return / refund</h3>
                    <button type="button" wire:click="$set('showReturn', false)" class="text-zinc-400 hover:text-zinc-700" aria-label="Close"><flux:icon.x-mark class="size-5" /></button>
                </div>

                <div class="flex gap-2">
                    <flux:input wire:model="returnSearch" wire:keydown.enter="findReturnOrder" placeholder="Order number (e.g. ORD-…)" class="flex-1" />
                    <flux:button variant="outline" wire:click="findReturnOrder">Find</flux:button>
                </div>
                <flux:error name="returnSearch" />

                @if ($returnOrder)
                    <p class="mt-3 text-xs text-zinc-500">{{ $returnOrder->order_number }} · {{ $returnOrder->customer_name }} · total {{ number_format((float) $returnOrder->total, 2) }}@if ($returnOrder->refundedTotal() > 0) · already refunded {{ number_format($returnOrder->refundedTotal(), 2) }}@endif</p>
                    <div class="mt-2 max-h-[240px] divide-y divide-zinc-100 overflow-y-auto rounded-lg border border-zinc-200">
                        @foreach ($returnOrder->items as $item)
                            @php $left = $item->quantity - ($returnedQty[$item->id] ?? 0); @endphp
                            <div class="flex items-center justify-between gap-3 px-3 py-2 text-[13px]" wire:key="ret-{{ $item->id }}">
                                <span class="min-w-0">
                                    <span class="block truncate text-zinc-900">{{ $item->item_name }}</span>
                                    <span class="text-[11px] text-zinc-500">{{ $item->quantity }} sold · {{ $left }} can come back @if ($item->variations)· {{ collect($item->variations)->implode(', ') }}@endif</span>
                                </span>
                                <input type="number" min="0" max="{{ $left }}" wire:model.live.debounce.300ms="returnQty.{{ $item->id }}" @disabled($left < 1)
                                    class="h-8 w-16 rounded-lg border border-zinc-200 px-2 text-right text-sm tabular-nums disabled:opacity-40">
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <select wire:model="refundMethod" class="h-8 rounded-lg border border-zinc-200 bg-white px-2 text-sm">
                            @foreach ($paymentMethods as $key => $label)
                                <option value="{{ $key }}">Refund to: {{ $key === 'cod' ? 'Cash' : $label }}</option>
                            @endforeach
                        </select>
                        <flux:input wire:model="refundReason" placeholder="Reason (optional)" />
                    </div>
                    <div class="mt-2"><flux:checkbox wire:model="restock" label="Put the items back in stock" /></div>

                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-sm text-zinc-500">Refund <span class="text-2xl font-bold tabular-nums text-zinc-900">{{ number_format($refundDue, 2) }}</span></span>
                        <flux:button variant="primary" class="!h-8" wire:click="submitReturn" wire:confirm="Refund {{ number_format($refundDue, 2) }}?" :disabled="$refundDue <= 0">Refund</flux:button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
