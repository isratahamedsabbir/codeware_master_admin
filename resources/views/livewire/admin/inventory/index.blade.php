<div>
    <div class="mb-3">
        @include('partials._admin-breadcrumbs', ['routeName' => 'admin.inventory', 'title' => 'Inventory'])
    </div>

    <div class="overflow-hidden rounded-[5px] bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3 p-4">
            <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm">
                <button type="button" wire:click="$set('tab', 'stock')" class="rounded-md px-3 py-1 font-medium {{ $tab === 'stock' ? 'bg-indigo-600 text-white' : 'text-zinc-600' }}">Stock</button>
                <button type="button" wire:click="$set('tab', 'history')" class="rounded-md px-3 py-1 font-medium {{ $tab === 'history' ? 'bg-indigo-600 text-white' : 'text-zinc-600' }}">History</button>
            </div>
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search product, SKU or barcode" class="max-w-xs" />
            @if ($tab === 'stock')
                <label class="flex items-center gap-2 text-sm text-zinc-600">
                    <input type="checkbox" wire:model.live="lowOnly" class="rounded border-zinc-300">
                    Low stock only
                    @if ($lowCount > 0)<span class="rounded-full bg-amber-100 px-2 text-xs font-semibold text-amber-700">{{ $lowCount }}</span>@endif
                </label>
            @endif
            <span class="ml-auto text-xs text-zinc-400">Low stock = {{ $min }} or fewer (Products → settings)</span>
        </div>

        @if ($tab === 'stock')
            <table class="w-full text-sm">
                <thead class="border-y border-zinc-100 bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr><th class="px-4 py-2">Product</th><th class="px-4 py-2">SKU / barcode</th><th class="px-4 py-2 text-right">On hand</th><th class="px-4 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($products as $product)
                        @php $low = $product->quantity === null || (int) $product->quantity <= $min; @endphp
                        <tr wire:key="inv-{{ $product->id }}">
                            <td class="px-4 py-2.5">
                                <p class="font-medium text-zinc-900">{{ $product->getTranslation('name', 'en', false) }}</p>
                                @foreach ($product->visibleVariations() as $row)
                                    <p class="text-[11px] text-zinc-500">{{ collect($row['attributes'] ?? [])->map(fn ($v, $k) => "$k: $v")->implode(' · ') }} — <span class="tabular-nums {{ (int) ($row['quantity'] ?? 0) <= $min ? 'font-semibold text-amber-600' : '' }}">{{ (int) ($row['quantity'] ?? 0) }}</span></p>
                                @endforeach
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-zinc-500">{{ $product->sku }}@if ($product->barcode)<br>{{ $product->barcode }}@endif</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">
                                <span class="font-semibold {{ $low ? 'text-amber-600' : 'text-zinc-900' }}">{{ (int) $product->quantity }}</span>
                                @if ($low)<span class="ml-1 rounded bg-amber-100 px-1.5 text-[10px] font-semibold text-amber-700">LOW</span>@endif
                            </td>
                            <td class="px-4 py-2.5 text-right"><flux:button size="sm" variant="outline" wire:click="adjust({{ $product->id }})">Adjust</flux:button></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-zinc-400">No products.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $products->links() }}</div>
        @else
            <table class="w-full text-sm">
                <thead class="border-y border-zinc-100 bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
                    <tr><th class="px-4 py-2">When</th><th class="px-4 py-2">Product</th><th class="px-4 py-2">Type</th><th class="px-4 py-2 text-right">Change</th><th class="px-4 py-2 text-right">Balance</th><th class="px-4 py-2">By / note</th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($movements as $m)
                        <tr wire:key="mv-{{ $m->id }}">
                            <td class="px-4 py-2 text-xs text-zinc-500">{{ $m->created_at->toDisplay() }}</td>
                            <td class="px-4 py-2">{{ $m->product?->getTranslation('name', 'en', false) }}@if ($m->variation)<span class="block text-[11px] text-zinc-500">{{ $m->variation }}</span>@endif</td>
                            <td class="px-4 py-2">{{ $m->typeLabel() }}@if ($m->supplier)<span class="block text-[11px] text-zinc-500">{{ $m->supplier }}</span>@endif</td>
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
