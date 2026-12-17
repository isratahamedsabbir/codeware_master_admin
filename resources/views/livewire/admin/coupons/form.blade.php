@php
    $currency = (string) \App\Models\Setting::get('currency_code', 'BDT');
    $isPct = $type === 'percentage';
    $offLabel = $value !== '' ? ($isPct ? rtrim(rtrim(number_format((float) $value, 2), '0'), '.').'%' : number_format((float) $value, 2).' '.$currency) : '—';
@endphp
<div class="max-w-[1600px] w-full mx-auto flex-1">

    @push('page-header-actions')
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route('admin.coupons') }}" wire:navigate>
            Back
        </flux:button>
    @endpush

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">

        {{-- Left: the form --}}
        <div class="xl:col-span-2 space-y-5">

            <x-admin-section-card icon="ticket" title="Coupon code" description="What customers type at checkout.">
                <flux:field>
                    <flux:label>Code <span class="text-red-500 ml-0.5">*</span><x-field-hint text="Always stored uppercase." /></flux:label>
                    <div class="flex items-center gap-2">
                        <flux:input wire:model.live.debounce.300ms="code" placeholder="e.g. SAVE20" class="uppercase font-mono tracking-wider" />
                        <button type="button" wire:click="generateCode"
                            class="shrink-0 inline-flex items-center gap-1.5 px-4 h-8 text-sm font-medium rounded-lg border border-zinc-300 text-zinc-700 hover:bg-zinc-50 cursor-pointer">
                            <flux:icon.sparkles class="size-4" /> Generate
                        </button>
                    </div>
                    <flux:error name="code" />
                </flux:field>
            </x-admin-section-card>

            <x-admin-section-card icon="receipt-percent" title="Discount" description="How much the customer saves." iconColor="bg-emerald-50 text-emerald-600">
                <div>
                    <flux:label class="mb-2">Discount type <span class="text-red-500 ml-0.5">*</span></flux:label>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (['percentage' => ['Percentage', 'e.g. 20% off'], 'fixed' => ['Fixed amount', 'e.g. 500 '.$currency.' off']] as $key => [$label, $hint])
                            <button type="button" wire:click="$set('type', '{{ $key }}')"
                                class="text-left rounded-lg border px-4 py-3 cursor-pointer transition-colors {{ $type === $key ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-100' : 'border-zinc-200 hover:bg-zinc-50' }}">
                                <span class="block text-sm font-semibold text-zinc-800">{{ $label }}</span>
                                <span class="block text-xs text-zinc-500">{{ $hint }}</span>
                            </button>
                        @endforeach
                    </div>
                    <flux:error name="type" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <flux:field>
                        <flux:label>Value <span class="text-red-500 ml-0.5">*</span></flux:label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" wire:model.live="value" placeholder="{{ $isPct ? '20' : '500' }}"
                                class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700 outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 pe-14" />
                            <span class="absolute inset-y-0 end-3 flex items-center text-sm text-zinc-500">{{ $isPct ? '%' : $currency }}</span>
                        </div>
                        <flux:error name="value" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Minimum order amount</flux:label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" wire:model.live="min_order_amount" placeholder="No minimum"
                                class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700 outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 pe-14" />
                            <span class="absolute inset-y-0 end-3 flex items-center text-sm text-zinc-500">{{ $currency }}</span>
                        </div>
                        <flux:error name="min_order_amount" />
                    </flux:field>
                </div>
            </x-admin-section-card>

            <x-admin-section-card icon="adjustments-horizontal" title="Usage limits &amp; validity" description="Leave a field blank for no limit." iconColor="bg-amber-50 text-amber-600">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <flux:field>
                        <flux:label>Total uses<x-field-hint text="How many times the coupon can be used in all." /></flux:label>
                        <input type="number" min="1" wire:model.live="max_uses" placeholder="Unlimited" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700 outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                        <flux:error name="max_uses" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Limit per customer<x-field-hint text="How many times one customer (same account or email) can use it." /></flux:label>
                        <input type="number" min="1" wire:model.live="max_uses_per_user" placeholder="No limit" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700 outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                        <flux:error name="max_uses_per_user" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Expires on<x-field-hint text="Leave blank for a coupon that never expires." /></flux:label>
                        <input type="date" wire:model.live="expires_at" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700 outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                        <flux:error name="expires_at" />
                    </flux:field>
                </div>
            </x-admin-section-card>

            <x-admin-section-card icon="shopping-bag" title="Applies to" description="Leave empty to apply to any order." iconColor="bg-sky-50 text-sky-600">
            <flux:field>
                <flux:label>Applies To<x-field-hint text="Leave empty for this coupon to apply to any order. Add one or more products to restrict it to just those." /></flux:label>

                <div
                    x-data="{
                        productIds: @entangle('product_ids'),
                        allProducts: @js($this->products->map(fn ($product) => ['id' => $product->id, 'name' => $product->getTranslation('name', \App\Support\Locale::primary(), false)])),
                        query: '',
                        open: false,
                        panelStyle: '',
                        get filtered() {
                            const q = this.query.trim().toLowerCase();
                            return this.allProducts.filter(p => !this.productIds.includes(p.id) && (!q || p.name.toLowerCase().includes(q)));
                        },
                        get selected() {
                            return this.productIds.map(id => this.allProducts.find(p => p.id === id)).filter(Boolean);
                        },
                        updatePosition() {
                            this.$nextTick(() => {
                                const trigger = this.$refs.productBox;
                                if (!trigger) return;
                                const rect = trigger.getBoundingClientRect();
                                this.panelStyle = `top:${rect.bottom + 4}px; left:${rect.left}px; width:${rect.width}px;`;
                            });
                        },
                        openDropdown() {
                            this.open = true;
                            this.updatePosition();
                        },
                        addProduct(id) {
                            if (!this.productIds.includes(id)) this.productIds.push(id);
                            this.query = '';
                            this.$refs.productSearch.focus();
                        },
                        removeProduct(id) {
                            this.productIds = this.productIds.filter(existing => existing !== id);
                        },
                        init() {
                            const handler = (e) => {
                                if (!this.$refs.productSearch || !document.body.contains(this.$refs.productSearch)) {
                                    document.removeEventListener('click', handler);
                                    return;
                                }
                                if (!this.open) return;
                                if (this.$refs.productBox && this.$refs.productBox.contains(e.target)) return;
                                if (e.target.closest('[data-coupon-product-panel]')) return;
                                this.open = false;
                            };
                            document.addEventListener('click', handler);
                            window.addEventListener('resize', () => this.open && this.updatePosition());
                            window.addEventListener('scroll', () => this.open && this.updatePosition(), true);
                        },
                    }"
                    class="relative"
                >
                    <div x-ref="productBox" @click="$refs.productSearch.focus()"
                        class="flex flex-wrap items-center gap-1.5 min-h-9 w-full rounded-lg border border-zinc-200 px-2 py-1.5 cursor-text focus-within:border-indigo-400 focus-within:ring-2 focus-within:ring-indigo-100 transition-all">
                        <template x-for="product in selected" :key="product.id">
                            <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 pl-2.5 pr-1.5 py-1 text-xs font-medium text-indigo-700">
                                <span x-text="product.name"></span>
                                <button type="button" @click.stop="removeProduct(product.id)"
                                    class="rounded-full p-0.5 hover:bg-indigo-100 transition-colors">
                                    <flux:icon name="x-mark" variant="micro" class="size-3" />
                                </button>
                            </span>
                        </template>

                        <input type="text" x-ref="productSearch" x-model="query" @focus="openDropdown()" @input="open = true; updatePosition()"
                            placeholder="Search products…"
                            class="flex-1 min-w-25 border-0 p-0.5 text-sm outline-none focus:ring-0" />
                    </div>

                    <template x-teleport="body">
                        <div data-coupon-product-panel x-show="open && filtered.length" x-cloak x-transition :style="panelStyle"
                            class="fixed z-50 max-h-56 overflow-y-auto rounded-lg border border-zinc-200 bg-white shadow-lg py-1">
                            <template x-for="product in filtered" :key="product.id">
                                <button type="button" @click="addProduct(product.id)"
                                    class="block w-full px-3 py-1.5 text-left text-sm text-zinc-700 hover:bg-zinc-50 transition-colors"
                                    x-text="product.name"></button>
                            </template>
                        </div>
                    </template>

                    <p x-show="open && query && !filtered.length" x-cloak class="mt-1 text-xs text-zinc-400">
                        No matching products.
                    </p>

                    @if ($this->products->isEmpty())
                        <p class="mt-1 text-xs text-zinc-400">No products yet.</p>
                    @endif
                </div>
                <flux:error name="product_ids" />
            </flux:field>
            </x-admin-section-card>
        </div>

        {{-- Right: live preview + save --}}
        <div class="space-y-5 xl:sticky xl:top-24">
            <div class="rounded-[5px] bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-zinc-200 text-xs font-semibold uppercase tracking-wider text-zinc-500">Preview</div>
                <div class="p-5">
                    <div class="rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white p-5 text-center shadow-md">
                        <p class="text-xs uppercase tracking-widest text-white/70">Coupon</p>
                        <p class="mt-1 text-3xl font-bold">{{ $offLabel }} <span class="text-base font-semibold text-white/80">OFF</span></p>
                        <div class="mt-4 inline-block rounded-lg border-2 border-dashed border-white/50 px-4 py-1.5 font-mono text-lg tracking-[0.2em]">{{ $code !== '' ? strtoupper($code) : 'YOURCODE' }}</div>
                    </div>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Minimum order</dt><dd class="font-medium text-zinc-800">{{ $min_order_amount !== '' ? $min_order_amount.' '.$currency : 'None' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Total uses</dt><dd class="font-medium text-zinc-800">{{ $max_uses !== '' ? $max_uses : 'Unlimited' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Per customer</dt><dd class="font-medium text-zinc-800">{{ $max_uses_per_user !== '' ? $max_uses_per_user : 'No limit' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Expires</dt><dd class="font-medium text-zinc-800">{{ $expires_at !== '' ? \Carbon\Carbon::parse($expires_at)->format('d M Y') : 'Never' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Products</dt><dd class="font-medium text-zinc-800">{{ count($product_ids) ?: 'All' }}</dd></div>
                    </dl>
                </div>
                <div class="border-t border-zinc-200 bg-zinc-50 px-5 py-4">
                    <button wire:click="save" wire:loading.attr="disabled" wire:target="save"
                        class="admin-btn-save w-full inline-flex items-center justify-center gap-2 px-5 h-8 text-sm font-medium rounded-lg text-white disabled:opacity-60 transition-colors cursor-pointer">
                        <svg wire:loading.remove wire:target="save" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                            <polyline points="17 21 17 13 7 13 7 21" />
                            <polyline points="7 3 7 8 15 8" />
                        </svg>
                        <svg wire:loading wire:target="save" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" stroke-opacity="0.25" />
                            <path d="M21 12a9 9 0 0 0-9-9" stroke-opacity="1" />
                        </svg>
                        <span wire:loading.remove wire:target="save">{{ $couponId ? 'Update Coupon' : 'Create Coupon' }}</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </button>
                    @unless ($couponId)
                        <p class="mt-2 text-center text-xs text-zinc-500">New coupons start inactive — switch them on from the list.</p>
                    @endunless
                </div>
            </div>
        </div>
    </div>
</div>
