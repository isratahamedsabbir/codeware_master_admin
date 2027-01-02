<div>
    <div class="mb-3">
        @include('partials._admin-breadcrumbs', ['routeName' => 'admin.inventory', 'title' => 'Inventory'])
    </div>

    <div class="mb-3 grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach (array_filter([
            ['all', 'Products', number_format($stats['products']), 'text-zinc-900', 'All physical products'],
            [null, 'Units on hand', number_format($stats['units']), 'text-zinc-900', 'Total across all products'],
            $seesCosts ? [null, 'Stock value', number_format($stats['value'], 2), 'text-zinc-900', $stats['uncosted'] ? $stats['uncosted'].' stocked without a cost price' : 'On hand × cost price'] : null,
            ['low', 'Low stock', $stats['low'], 'text-amber-600', 'At or below the reorder level'],
            ['out', 'Out of stock', $stats['out'], 'text-rose-600', 'Nothing left to sell'],
        ]) as [$lv, $label, $val, $color, $hint])
            <button type="button" @if ($lv) wire:click="setLevel('{{ $lv }}')" @endif class="rounded-[5px] bg-white p-4 text-left shadow-sm {{ $lv ? 'cursor-pointer hover:shadow' : 'cursor-default' }} {{ $lv && $lv !== 'all' && $level === $lv && $tab === 'stock' ? 'ring-2 ring-indigo-500' : '' }}">
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums {{ $color }}">{{ $val }}</p>
                <p class="mt-0.5 text-[11px] text-zinc-400">{{ $hint }}</p>
            </button>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-[5px] bg-white shadow-sm">
        {{-- Filters: same toolbar as the other admin tables, search on the right --}}
        <div class="px-6 py-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <x-per-page-select :options="$this->perPageOptions()" />

                <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm">
                    <button type="button" wire:click="$set('tab', 'stock')" class="rounded-md px-3 py-1 font-medium {{ $tab === 'stock' ? 'bg-indigo-600 text-white' : 'text-zinc-600' }}">Stock</button>
                    <button type="button" wire:click="$set('tab', 'history')" class="rounded-md px-3 py-1 font-medium {{ $tab === 'history' ? 'bg-indigo-600 text-white' : 'text-zinc-600' }}">History</button>
                </div>

                @if ($tab === 'stock')
                    <flux:select wire:model.live="level" class="sm:w-[190px]">
                        <flux:select.option value="all">All stock levels</flux:select.option>
                        <flux:select.option value="in">In stock</flux:select.option>
                        <flux:select.option value="low">Low stock ({{ $stats['low'] }})</flux:select.option>
                        <flux:select.option value="out">Out of stock ({{ $stats['out'] }})</flux:select.option>
                    </flux:select>
                @else
                    <flux:select wire:model.live="moveType" class="sm:w-[190px]">
                        <flux:select.option value="">All movements</flux:select.option>
                        @foreach (\App\Models\StockMovement::TYPES as $key => $label)
                            <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif

                <span class="text-xs text-zinc-400 sm:ml-auto">Reorder level {{ $min }} unless a product has its own</span>
                <div class="relative max-w-xs">
                    <flux:input wire:model.live.debounce.300ms="search" placeholder="Search product, SKU or barcode…" icon="magnifying-glass" />
                </div>
            </div>
        </div>

        @if ($tab === 'stock')
            <div class="overflow-x-auto"><div class="border-y border-zinc-200"><table class="w-full divide-y divide-gray-200">
                <thead>
                    <tr class="bg-zinc-50/80 border-b border-zinc-200"><th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Product</th><th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">SKU / barcode</th><th class="px-4 py-3 !text-right text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">On hand</th><th class="px-4 py-3 !text-right text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Reorder at</th>@if ($seesCosts)<th class="px-4 py-3 !text-right text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Unit cost</th>@endif<th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Status</th><th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider"></th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($products as $product)
                        @php $qty = (int) $product->quantity; $out = $product->stock_status === 'out'; $low = $product->stock_status === 'low'; @endphp
                        <tr wire:key="inv-{{ $product->id }}" class="hover:bg-indigo-50/30 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-start gap-3">
                                    <div class="size-10 shrink-0 overflow-hidden rounded-md bg-zinc-100">
                                        @if ($product->featured_image)<img src="{{ $product->featured_image }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">@endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-medium text-zinc-900">{{ $product->getTranslation('name', 'en', false) }}</p>
                                        @if ($product->hasVisibleVariations())
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach ($product->visibleVariations() as $i => $row)
                                                    @php $vq = (int) ($row['quantity'] ?? 0); @endphp
                                                    <button type="button" @if ($changesStock) wire:click="adjust({{ $product->id }}, {{ $i }})" title="Adjust this option" @else disabled @endif
                                                        class="rounded-full border px-2 py-0.5 text-[11px] hover:border-indigo-400 {{ $vq <= 0 ? 'border-rose-200 bg-rose-50 text-rose-700' : ($vq <= $product->reorderLevel($row['attributes'] ?? []) ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-zinc-200 text-zinc-600') }}">
                                                        {{ collect($row['attributes'] ?? [])->map(fn ($v, $k) => "$k: $v")->implode(' · ') }} <span class="font-semibold tabular-nums">{{ $vq }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-zinc-500">{{ $product->sku ?: '—' }}@if ($product->barcode)<br>{{ $product->barcode }}@endif</td>
                            <td class="px-4 py-3 text-right text-base font-semibold tabular-nums {{ $out ? 'text-rose-600' : ($low ? 'text-amber-600' : 'text-zinc-900') }}">{{ $qty }}</td>
                            <td class="px-4 py-3 text-right text-sm tabular-nums text-zinc-500">{{ $product->reorderLevel() }}</td>
                            @if ($seesCosts)
                            <td class="px-4 py-3 text-right text-sm tabular-nums text-zinc-500">{{ $product->unitCost() !== null ? number_format($product->unitCost(), 2) : '—' }}</td>
                            @endif
                            <td class="px-4 py-3">
                                @if ($out)<span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">OUT OF STOCK</span>
                                @elseif ($low)<span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">LOW</span>
                                @else<span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">IN STOCK</span>@endif
                            </td>
                            <td class="px-4 py-3 text-right">@if ($changesStock)<flux:button size="sm" variant="outline" wire:click="adjust({{ $product->id }})">Adjust</flux:button>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-400">No products match.</td></tr>
                    @endforelse
                </tbody>
            </table></div></div>
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3">
                <p class="text-xs text-zinc-500">
                    @if ($products->total() > 0)
                        Showing <span class="font-medium text-zinc-700">{{ $products->firstItem() }}–{{ $products->lastItem() }}</span> of <span class="font-medium text-zinc-700">{{ $products->total() }}</span> products
                    @endif
                </p>
                {{ $products->links() }}
            </div>
        @else
            <div class="overflow-x-auto"><div class="border-y border-zinc-200"><table class="w-full divide-y divide-gray-200">
                <thead>
                    <tr class="bg-zinc-50/80 border-b border-zinc-200"><th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">When</th><th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Product</th><th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Type</th><th class="px-4 py-3 !text-right text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Change</th><th class="px-4 py-3 !text-right text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Balance</th>@if ($seesCosts)<th class="px-4 py-3 !text-right text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Unit cost</th>@endif<th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">By / note</th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($movements as $m)
                        <tr wire:key="mv-{{ $m->id }}" class="hover:bg-indigo-50/30 transition-colors">
                            <td class="px-4 py-3 text-xs text-zinc-500">{{ $m->created_at->toDisplay() }}</td>
                            <td class="px-4 py-3">{{ $m->product?->getTranslation('name', 'en', false) }}@if ($m->variation)<span class="block text-[11px] text-zinc-500">{{ $m->variation }}</span>@endif</td>
                            <td class="px-4 py-3"><span class="rounded px-1.5 py-0.5 text-[11px] font-medium {{ $m->change < 0 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $m->typeLabel() }}</span>@if ($m->order && \App\Support\AdminAccess::allowsRoute(auth()->user(), 'admin.orders.show'))<a href="{{ route('admin.orders.show', $m->order->id) }}" class="ml-1 text-[11px] text-indigo-600 hover:underline">{{ $m->order->order_number }}</a>@endif @if ($m->supplier)<span class="block text-[11px] text-zinc-500">{{ $m->supplier }}</span>@endif</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums {{ $m->change < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $m->balance }}</td>
                            @if ($seesCosts)
                            <td class="px-4 py-3 text-right text-sm tabular-nums text-zinc-500">{{ $m->unit_cost !== null ? number_format((float) $m->unit_cost, 2) : '—' }}</td>
                            @endif
                            <td class="px-4 py-3 text-xs text-zinc-500">{{ $m->user?->name }}@if ($m->note) · {{ $m->note }}@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-400">No stock movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table></div></div>
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3">
                <p class="text-xs text-zinc-500">
                    @if ($movements->total() > 0)
                        Showing <span class="font-medium text-zinc-700">{{ $movements->firstItem() }}–{{ $movements->lastItem() }}</span> of <span class="font-medium text-zinc-700">{{ $movements->total() }}</span> movements
                    @endif
                </p>
                {{ $movements->links() }}
            </div>
        @endif
    </div>

    @if ($adjusting)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:click.self="closeAdjust">
            <div class="w-full max-w-md space-y-3 rounded-xl bg-white p-5 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <h3 class="text-sm font-semibold text-zinc-900">{{ $adjusting->getTranslation('name', 'en', false) }}</h3>
                    <button type="button" wire:click="closeAdjust" class="text-zinc-400 hover:text-zinc-700" aria-label="Close"><flux:icon.x-mark class="size-5" /></button>
                </div>

                @if ($adjusting->hasVisibleVariations())
                    <flux:field>
                        <flux:label>Option</flux:label>
                        <select wire:model="variantIndex" class="h-9 w-full rounded-lg border border-zinc-200 bg-white px-2 text-sm">
                            <option value="">Choose…</option>
                            @foreach ($adjusting->visibleVariations() as $i => $row)
                                <option value="{{ $i }}">{{ collect($row['attributes'] ?? [])->map(fn ($v, $k) => "$k: $v")->implode(' · ') }} ({{ (int) ($row['quantity'] ?? 0) }} on hand)</option>
                            @endforeach
                        </select>
                        <flux:error name="variantIndex" />
                    </flux:field>
                @else
                    <p class="text-sm text-zinc-500">On hand: <span class="font-semibold text-zinc-900">{{ (int) $adjusting->quantity }}</span></p>
                @endif

                <div class="grid grid-cols-3 gap-2 text-sm">
                    @foreach (['in' => 'Stock in', 'out' => 'Remove', 'set' => 'Set to'] as $key => $label)
                        <button type="button" wire:click="setMode('{{ $key }}')" class="rounded-lg border px-2 py-1.5 font-medium {{ $mode === $key ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-zinc-200 text-zinc-700' }}">{{ $label }}</button>
                    @endforeach
                </div>

                <flux:field>
                    <flux:label>{{ $mode === 'set' ? 'Counted quantity' : 'Quantity' }}</flux:label>
                    <flux:input type="number" min="0" wire:model="quantity" />
                    <flux:error name="quantity" />
                </flux:field>

                @if ($mode === 'in')
                    @if ($seesCosts)
                    <flux:field>
                        <flux:label>Cost per unit (optional)<x-field-hint text="If it differs from the current cost, the product's cost becomes the average of the old and the new stock." /></flux:label>
                        <flux:input type="number" min="0" step="0.01" wire:model="unitCost" />
                        <flux:error name="unitCost" />
                    </flux:field>
                    @endif
                    <flux:input wire:model="supplier" placeholder="Supplier (optional)" />
                @elseif ($mode === 'out')
                    <select wire:model="type" class="h-9 w-full rounded-lg border border-zinc-200 bg-white px-2 text-sm">
                        <option value="damage">Damaged / lost</option>
                        <option value="adjustment">Correction</option>
                    </select>
                @endif
                <flux:input wire:model="note" placeholder="Note (optional)" />

                <flux:button variant="primary" class="w-full" wire:click="save">Save</flux:button>
            </div>
        </div>
    @endif
</div>
