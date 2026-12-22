<div class="w-full">

    @push('page-header-actions')
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route('admin.orders') }}" wire:navigate>
            Back to Orders
        </flux:button>
    @endpush

    <div class="mb-3">
        @include('partials._admin-breadcrumbs', ['routeName' => 'admin.orders.pos', 'title' => 'POS'])
    </div>

    @php
        $defaultLogo = \App\Models\Setting::get('sidebar_logo') ?: (\App\Models\Setting::get('site_icon') ?: '/default/logo.png');
    @endphp

    {{-- App-like screen: the two panels share the viewport height and scroll on their own. --}}
    <div class="flex flex-col gap-4 lg:h-[calc(100vh-170px)] lg:min-h-[560px] lg:flex-row">

        {{-- ───────── Products ───────── --}}
        <section class="flex min-h-[420px] min-w-0 flex-1 flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm">
            <div class="space-y-3 border-b border-zinc-100 p-4">
                <div class="flex items-center gap-3">
                    <div class="flex-1">
                        <flux:input wire:model.live.debounce.250ms="search" wire:keydown.enter="addFirst" icon="magnifying-glass"
                            placeholder="Search product, or scan a barcode / SKU and press Enter…" autofocus />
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
                                class="flex h-8 items-center gap-2 rounded-lg border px-3 text-sm font-medium transition {{ $pk['active'] ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-zinc-200 bg-white text-zinc-700 hover:border-indigo-300' }}">
                                <x-dynamic-component :component="'flux::icon.'.$pk['icon']" class="size-4" />
                                <span class="text-zinc-400">{{ $pk['label'] }}:</span>
                                <span class="max-w-[160px] truncate">{{ $pk['active'] ? $catName($pk['active']) : 'All' }}</span>
                                <flux:icon.chevron-down class="size-4 text-zinc-400" />
                            </button>

                            <div x-show="open" x-cloak x-transition.origin.top.left
                                class="absolute left-0 z-30 mt-2 w-[min(560px,92vw)] rounded-xl border border-zinc-200 bg-white p-3 shadow-xl">
                                <input x-ref="q" x-model="q" type="text" placeholder="Search {{ strtolower($pk['label']) }}…"
                                    class="mb-3 w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                <div class="grid max-h-72 grid-cols-2 gap-1.5 overflow-y-auto pr-1 sm:grid-cols-3">
                                    <button type="button" x-show="! q" x-on:click="$wire.set('{{ $pk['key'] }}', ''); open = false"
                                        class="flex items-center justify-between rounded-lg px-3 py-2 text-left text-sm {{ $pk['active'] ? 'text-zinc-700 hover:bg-zinc-50' : 'bg-indigo-600 font-semibold text-white' }}">
                                        <span>{{ $pk['all'] }}</span>
                                    </button>
                                    @foreach ($pk['items'] as $item)
                                        @php $on = (string) ${$pk['key']} === (string) $item->id; @endphp
                                        <button type="button" wire:key="{{ $pk['key'] }}-{{ $item->id }}"
                                            x-show="! q || @js(mb_strtolower($catName($item))).includes(q.toLowerCase())"
                                            x-on:click="$wire.set('{{ $pk['key'] }}', '{{ $item->id }}'); open = false"
                                            class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition {{ $on ? 'bg-indigo-600 font-semibold text-white' : 'text-zinc-700 hover:bg-indigo-50' }}">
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

            <div class="flex-1 overflow-y-auto bg-zinc-50/50 p-4">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                    @forelse ($products as $product)
                        @php
                            $stocked = $product->inStock();
                            $sale = $product->hasDiscount() ? (float) $product->discount_price : null;
                            $off = $sale !== null ? \App\Models\Product::percentOff((float) $product->price, $sale) : null;
                            $inCart = collect($cart)->where('product_id', $product->id)->sum('quantity');
                            $name = $product->getTranslation('name', 'en', false);
                        @endphp
                        <button type="button" wire:key="p-{{ $product->id }}" wire:click="addProduct({{ $product->id }})"
                            @disabled(! $stocked)
                            class="group relative flex flex-col overflow-hidden rounded-xl border bg-white text-left shadow-sm transition duration-150 active:scale-[0.98] hover:-translate-y-0.5 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-sm {{ $inCart ? 'border-indigo-500 ring-2 ring-indigo-200' : 'border-zinc-200 hover:border-indigo-300' }}">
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
                                    <span class="absolute right-2 top-2 flex min-w-6 items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 text-xs font-bold text-white shadow">{{ $inCart }}</span>
                                @endif
                                @unless ($stocked)
                                    <span class="absolute inset-x-0 bottom-0 bg-rose-600/90 py-0.5 text-center text-[10px] font-semibold uppercase tracking-wide text-white">Out of stock</span>
                                @endunless
                            </div>
                            <div class="flex flex-1 flex-col gap-1.5 p-3">
                                <span class="line-clamp-2 min-h-[2.4rem] text-[13px] font-medium leading-snug text-zinc-900">{{ $name }}</span>
                                <div class="mt-auto flex items-center justify-between gap-2">
                                    <span class="flex items-baseline gap-1.5">
                                        @if ($sale !== null)
                                            <span class="text-[15px] font-bold tabular-nums text-rose-600">{{ number_format($sale, 2) }}</span>
                                            <span class="text-[11px] tabular-nums text-zinc-400 line-through">{{ number_format((float) $product->price, 2) }}</span>
                                        @else
                                            <span class="text-[15px] font-bold tabular-nums text-zinc-900">{{ number_format((float) $product->price, 2) }}</span>
                                        @endif
                                    </span>
                                    @if ($stocked && $product->hasVisibleVariations())
                                        <span class="rounded-md bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600">Options</span>
                                    @elseif ($stocked)
                                        <span class="flex size-7 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white"><flux:icon.plus class="size-4" /></span>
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
        <aside class="flex w-full shrink-0 flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm lg:w-[400px]">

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
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Payment</dt><dd class="text-zinc-900">{{ \App\Support\PaymentMethods::label($lastOrder->payment_method) }}</dd></div>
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
                    <flux:button variant="outline" icon="printer" class="!h-8" href="{{ route('admin.orders.invoice', $lastOrder) }}" target="_blank">Print invoice</flux:button>
                    <flux:button variant="outline" icon="eye" class="!h-8" href="{{ route('admin.orders.show', $lastOrder->id) }}" wire:navigate>View order</flux:button>
                    <flux:button variant="primary" icon="plus" wire:click="newSale" class="col-span-2 !h-8 text-base">New sale</flux:button>
                </div>
            @else
                {{-- Header --}}
                <div class="flex shrink-0 items-center justify-between border-b border-zinc-100 px-5 py-3">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-zinc-900">
                        <flux:icon.shopping-cart class="size-4 text-indigo-600" /> Current sale
                        <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-600">{{ $lines->sum('quantity') }}</span>
                    </h3>
                    @if ($lines->isNotEmpty())
                        <button type="button" wire:click="clearCart" wire:confirm="Clear the cart?" class="text-xs font-medium text-rose-600 hover:underline">Clear all</button>
                    @endif
                </div>

                {{-- Lines (the only part that grows) --}}
                <div class="min-h-[110px] flex-1 divide-y divide-zinc-100 overflow-y-auto">
                    @forelse ($lines as $line)
                        <div wire:key="l-{{ $line['key'] }}" class="flex items-center gap-3 px-5 py-2.5">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-medium text-zinc-900">{{ $line['name'] }}</p>
                                @if ($line['attributes'])
                                    <p class="truncate text-[11px] text-indigo-600">{{ collect($line['attributes'])->map(fn ($v, $k) => "$k: $v")->implode(' · ') }}</p>
                                @endif
                                <p class="text-[11px] tabular-nums text-zinc-500">{{ number_format($line['price'], 2) }} each</p>
                            </div>
                            <div class="flex items-center overflow-hidden rounded-lg border border-zinc-200">
                                <button type="button" wire:click="decrement('{{ $line['key'] }}')" class="flex size-8 items-center justify-center text-lg text-zinc-600 hover:bg-zinc-100 active:bg-zinc-200">−</button>
                                <span class="w-8 text-center text-sm font-semibold tabular-nums">{{ $line['quantity'] }}</span>
                                <button type="button" wire:click="increment('{{ $line['key'] }}')" class="flex size-8 items-center justify-center text-lg text-zinc-600 hover:bg-zinc-100 active:bg-zinc-200">+</button>
                            </div>
                            <div class="w-[76px] text-right text-sm font-bold tabular-nums text-zinc-900">{{ number_format($line['total'], 2) }}</div>
                            <button type="button" wire:click="removeLine('{{ $line['key'] }}')" class="text-zinc-300 hover:text-rose-600" aria-label="Remove"><flux:icon.trash class="size-4" /></button>
                        </div>
                    @empty
                        <div class="flex h-full flex-col items-center justify-center gap-2 px-5 py-10 text-center text-zinc-400">
                            <flux:icon.shopping-bag class="size-10" />
                            <p class="text-sm">Cart is empty — tap a product or scan a barcode.</p>
                        </div>
                    @endforelse
                </div>
                @error('cart')<p class="shrink-0 bg-rose-50 px-5 py-2 text-xs text-rose-700">{{ $message }}</p>@enderror

                {{-- Footer: never scrolls away --}}
                <div class="shrink-0 border-t border-zinc-200 bg-zinc-50/70" x-data="{ cust: false, adj: {{ ($discount !== '' || $extraCharge !== '' || $coupon !== '') ? 'true' : 'false' }} }">

                    <div class="flex divide-x divide-zinc-200 border-b border-zinc-200 text-xs font-medium text-zinc-600">
                        <button type="button" x-on:click="cust = ! cust; adj = false" class="flex flex-1 items-center justify-center gap-1.5 py-2 hover:bg-white" x-bind:class="cust && 'bg-white text-indigo-600'">
                            <flux:icon.user class="size-4" />
                            <span class="max-w-[110px] truncate">{{ trim($customerName) ?: 'Walk-in customer' }}</span>
                        </button>
                        <button type="button" x-on:click="adj = ! adj; cust = false" class="flex flex-1 items-center justify-center gap-1.5 py-2 hover:bg-white" x-bind:class="adj && 'bg-white text-indigo-600'">
                            <flux:icon.receipt-percent class="size-4" />
                            Discount / charge
                            @if ((float) $discount > 0 || (float) $extraCharge > 0 || $coupon !== '')
                                <span class="size-1.5 rounded-full bg-indigo-600"></span>
                            @endif
                        </button>
                    </div>

                    <div x-show="cust" x-cloak class="space-y-2 border-b border-zinc-200 bg-white px-5 py-3">
                        <div class="grid grid-cols-2 gap-2">
                            <flux:input wire:model.live.debounce.400ms="customerName" placeholder="Name" />
                            <flux:input wire:model="customerPhone" placeholder="Phone" />
                        </div>
                        <flux:input type="email" wire:model="customerEmail" placeholder="Email (for invoice / account)" />
                        <flux:error name="customerEmail" />
                        <p class="text-[11px] leading-snug {{ trim($customerEmail) !== '' ? 'text-indigo-600' : 'text-zinc-400' }}">
                            @if (trim($customerEmail) !== '')
                                A customer account is created (or matched) from this name &amp; email, and the order is added to it.
                            @else
                                Add an email to create a customer account; leave blank for a walk-in sale.
                            @endif
                        </p>
                        <flux:input wire:model="notes" placeholder="Note (optional)" />
                    </div>

                    <div x-show="adj" x-cloak class="grid grid-cols-3 gap-2 border-b border-zinc-200 bg-white px-5 py-3">
                        <flux:field>
                            <flux:label class="text-xs">Coupon</flux:label>
                            <flux:input wire:model="coupon" placeholder="Code" />
                        </flux:field>
                        <flux:field>
                            <flux:label class="text-xs">Discount</flux:label>
                            <flux:input type="number" min="0" step="0.01" wire:model.live.debounce.300ms="discount" placeholder="0" />
                        </flux:field>
                        <flux:field>
                            <flux:label class="text-xs">Extra charge</flux:label>
                            <flux:input type="number" min="0" step="0.01" wire:model.live.debounce.300ms="extraCharge" placeholder="0" />
                        </flux:field>
                    </div>

                    {{-- Totals --}}
                    <div class="space-y-1 px-5 pt-3 text-sm">
                        @if ($totals['discount'] > 0 || $totals['charge'] > 0)
                            <div class="flex justify-between text-zinc-500"><span>Subtotal</span><span class="tabular-nums">{{ number_format($totals['subtotal'], 2) }}</span></div>
                        @endif
                        @if ($totals['discount'] > 0)
                            <div class="flex justify-between text-emerald-600"><span>Discount</span><span class="tabular-nums">&minus; {{ number_format($totals['discount'], 2) }}</span></div>
                        @endif
                        @if ($totals['charge'] > 0)
                            <div class="flex justify-between text-zinc-500"><span>Extra charge</span><span class="tabular-nums">{{ number_format($totals['charge'], 2) }}</span></div>
                        @endif
                        <div class="flex items-baseline justify-between pt-1">
                            <span class="text-sm font-semibold text-zinc-700">Total</span>
                            <span class="text-3xl font-bold tabular-nums text-zinc-900">{{ number_format($totals['total'], 2) }}</span>
                        </div>
                    </div>

                    {{-- Payment method: tap, not a dropdown --}}
                    <div class="flex flex-wrap gap-2 px-5 pt-3">
                        @foreach ($paymentMethods as $key => $label)
                            <button type="button" wire:key="pm-{{ $key }}" wire:click="$set('paymentMethod', '{{ $key }}')"
                                class="flex h-8 items-center rounded-lg border px-3 text-sm font-medium transition {{ $paymentMethod === $key ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-zinc-200 bg-white text-zinc-700 hover:border-indigo-300' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <flux:error name="paymentMethod" class="px-5" />

                    {{-- Cash tendered + quick amounts --}}
                    <div class="px-5 pt-3">
                        <div class="flex items-center gap-2">
                            <flux:input type="number" min="0" step="0.01" wire:model.live.debounce.250ms="received" placeholder="Cash received" class="flex-1" />
                            @if ($lines->isNotEmpty())
                                @php
                                    $t = $totals['total'];
                                    $quick = collect([$t, ceil($t / 100) * 100, ceil($t / 500) * 500, ceil($t / 1000) * 1000])->map(fn ($v) => round($v, 2))->unique()->filter(fn ($v) => $v > 0)->take(4);
                                @endphp
                                @foreach ($quick as $q)
                                    <button type="button" wire:click="setReceived('{{ $q }}')" class="flex h-8 items-center rounded-lg border border-zinc-200 bg-white px-3 text-sm font-medium tabular-nums text-zinc-700 hover:border-indigo-300 hover:text-indigo-600">{{ $q == $t ? 'Exact' : number_format($q, 0) }}</button>
                                @endforeach
                            @endif
                        </div>
                        @if ($received !== '' && $lines->isNotEmpty())
                            <p class="mt-1.5 text-sm font-medium {{ $totals['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $totals['change'] >= 0 ? 'Change to give' : 'Still due' }}: <span class="tabular-nums">{{ number_format(abs($totals['change']), 2) }}</span>
                            </p>
                        @endif
                    </div>

                    <div class="space-y-2.5 p-5 pt-3">
                        <flux:checkbox wire:model="markPaid" label="Paid in full — complete & deliver now" />
                        <flux:button variant="primary" class="w-full !h-8 text-base" icon="check" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" :disabled="$lines->isEmpty()">
                            Place sale · {{ number_format($totals['total'], 2) }}
                        </flux:button>
                    </div>
                </div>
            @endif
        </aside>
    </div>

    {{-- Option picker for products with variations --}}
    @if ($picking)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="closePicker">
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
                            class="flex w-full items-center justify-between gap-3 rounded-lg border border-zinc-200 px-4 py-2.5 text-left text-sm hover:border-indigo-300 disabled:cursor-not-allowed disabled:opacity-50">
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
</div>
