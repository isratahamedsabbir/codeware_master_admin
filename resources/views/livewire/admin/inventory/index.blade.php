<div>
    <div class="mb-3">
        @include('partials._admin-breadcrumbs', ['routeName' => 'admin.inventory', 'title' => 'Inventory'])
    </div>

    <div class="mb-3 grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ([
            ['all', 'Products', number_format($stats['products']), 'text-zinc-900', 'All physical products'],
            [null, 'Units on hand', number_format($stats['units']), 'text-zinc-900', 'Total across all products'],
            [null, 'Stock value', number_format($stats['value'], 2), 'text-zinc-900', 'On hand × selling price'],
            ['low', 'Low stock', $stats['low'], 'text-amber-600', '1 to '.$min.' left'],
            ['out', 'Out of stock', $stats['out'], 'text-rose-600', 'Nothing left to sell'],
        ] as [$lv, $label, $val, $color, $hint])
            <button type="button" @if ($lv) wire:click="setLevel('{{ $lv }}')" @endif class="rounded-[5px] bg-white p-4 text-left shadow-sm {{ $lv ? 'cursor-pointer hover:shadow' : 'cursor-default' }} {{ $lv && $lv !== 'all' && $level === $lv && $tab === 'stock' ? 'ring-2 ring-indigo-500' : '' }}">
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums {{ $color }}">{{ $val }}</p>
                <p class="mt-0.5 text-[11px] text-zinc-400">{{ $hint }}</p>
            </button>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-[5px] bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3 p-4">
            <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm">
                <button type="button" wire:click="$set('tab', 'stock')" class="rounded-md px-3 py-1 font-medium {{ $tab === 'stock' ? 'bg-indigo-600 text-white' : 'text-zinc-600' }}">Stock</button>
                <button type="button" wire:click="$set('tab', 'history')" class="rounded-md px-3 py-1 font-medium {{ $tab === 'history' ? 'bg-indigo-600 text-white' : 'text-zinc-600' }}">History</button>
            </div>
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search product, SKU or barcode" class="max-w-xs" />
            @if ($tab === 'stock')
                <select wire:model.live="level" class="h-9 rounded-lg border border-zinc-200 bg-white px-2 text-sm text-zinc-700">
                    <option value="all">All stock levels</option>
                    <option value="in">In stock</option>
                    <option value="low">Low stock ({{ $stats['low'] }})</option>
                    <option value="out">Out of stock ({{ $stats['out'] }})</option>
                </select>
            @else
                <select wire:model.live="moveType" class="h-9 rounded-lg border border-zinc-200 bg-white px-2 text-sm text-zinc-700">
                    <option value="">All movements</option>
                    @foreach (\App\Models\StockMovement::TYPES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            @endif
            <span class="ml-auto text-xs text-zinc-400">Low stock = {{ $min }} or fewer (Products → settings)</span>
        </div>

        @if ($tab === 'stock')
            <table class="w-full text-sm">
                <thead class="border-y border-zinc-100 bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr><th class="px-4 py-2">Product</th><th class="px-4 py-2">SKU / barcode</th><th class="px-4 py-2 !text-right">On hand</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($products as $product)
                        @php $qty = (int) $product->quantity; $out = $qty <= 0; $low = ! $out && $qty <= $min; @endphp
                        <tr wire:key="inv-{{ $product->id }}">
                            <td class="px-4 py-2.5">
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
                                                    <button type="button" wire:click="adjust({{ $product->id }}, {{ $i }})" title="Adjust this option"
                                                        class="rounded-full border px-2 py-0.5 text-[11px] hover:border-indigo-400 {{ $vq <= 0 ? 'border-rose-200 bg-rose-50 text-rose-700' : ($vq <= $min ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-zinc-200 text-zinc-600') }}">
                                                        {{ collect($row['attributes'] ?? [])->map(fn ($v, $k) => "$k: $v")->implode(' · ') }} <span class="font-semibold tabular-nums">{{ $vq }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-zinc-500">{{ $product->sku ?: '—' }}@if ($product->barcode)<br>{{ $product->barcode }}@endif</td>
                            <td class="px-4 py-2.5 text-right text-base font-semibold tabular-nums {{ $out ? 'text-rose-600' : ($low ? 'text-amber-600' : 'text-zinc-900') }}">{{ $qty }}</td>
                            <td class="px-4 py-2.5">
                                @if ($out)<span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">OUT OF STOCK</span>
                                @elseif ($low)<span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">LOW</span>
                                @else<span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">IN STOCK</span>@endif
                            </td>
                            <td class="px-4 py-2.5 text-right"><flux:button size="sm" variant="outline" wire:click="adjust({{ $product->id }})">Adjust</flux:button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-zinc-400">No products match.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $products->links() }}</div>
        @else
            <table class="w-full text-sm">
                <thead class="border-y border-zinc-100 bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr><th class="px-4 py-2">When</th><th class="px-4 py-2">Product</th><th class="px-4 py-2">Type</th><th class="px-4 py-2 !text-right">Change</th><th class="px-4 py-2 !text-right">Balance</th><th class="px-4 py-2">By / note</th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($movements as $m)
                        <tr wire:key="mv-{{ $m->id }}">
                            <td class="px-4 py-2 text-xs text-zinc-500">{{ $m->created_at->toDisplay() }}</td>
                            <td class="px-4 py-2">{{ $m->product?->getTranslation('name', 'en', false) }}@if ($m->variation)<span class="block text-[11px] text-zinc-500">{{ $m->variation }}</span>@endif</td>
                            <td class="px-4 py-2"><span class="rounded px-1.5 py-0.5 text-[11px] font-medium {{ $m->change < 0 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $m->typeLabel() }}</span>@if ($m->order)<a href="{{ route('admin.orders.show', $m->order->id) }}" class="ml-1 text-[11px] text-indigo-600 hover:underline">{{ $m->order->order_number }}</a>@endif @if ($m->supplier)<span class="block text-[11px] text-zinc-500">{{ $m->supplier }}</span>@endif</td>
                            <td class="px-4 py-2 text-right font-semibold tabular-nums {{ $m->change < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ $m->balance }}</td>
                            <td class="px-4 py-2 text-xs text-zinc-500">{{ $m->user?->name }}@if ($m->note) · {{ $m->note }}@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-400">No stock movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $movements->links() }}</div>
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
