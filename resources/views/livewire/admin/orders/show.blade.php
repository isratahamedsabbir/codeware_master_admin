<div class="w-full">

    @push('page-header-actions')
        <flux:button variant="primary" size="sm" icon="document-text" href="{{ route('admin.orders.invoice', $order) }}" target="_blank">View Invoice</flux:button>

        <flux:button variant="outline" size="sm" icon="printer" href="{{ route('admin.orders.address', $order) }}" target="_blank">Print Address</flux:button>

        @if ($order->items->contains(fn ($item) => $item->product?->hasWarranty()))
            <flux:button variant="outline" size="sm" icon="shield-check" href="{{ route('admin.orders.warranty', $order) }}" target="_blank">Warranty Card</flux:button>
        @endif

        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route('admin.orders') }}" wire:navigate>Back to Orders</flux:button>
    @endpush

    <div class="flex gap-5 items-start flex-wrap lg:flex-nowrap">

        {{-- Main --}}
        <div class="flex-1 min-w-0 space-y-5">

            {{-- Order summary: number, state, total, then who/where --}}
            @php
                $stTone = match ($order->status) {
                    'delivered' => 'bg-green-50 text-green-700 ring-green-600/20',
                    'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                    'shipped' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                    'processing' => 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
                    default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                };
                $payTone = match ($order->payment_status) {
                    'paid' => 'bg-green-50 text-green-700 ring-green-600/20',
                    'failed' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                    'refunded' => 'bg-zinc-100 text-zinc-600 ring-zinc-500/20',
                    default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                };
            @endphp
            <div class="bg-white rounded-[5px] border border-zinc-100 shadow-sm overflow-hidden">
                <div class="flex flex-wrap items-start justify-between gap-4 p-6">
                    <div class="min-w-0">
                        <flux:heading size="lg" class="mb-1">Order {{ $order->order_number }}</flux:heading>
                        <p class="text-sm text-zinc-500">Placed {{ $order->created_at->toDisplay() }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $stTone }}">Order: {{ ucfirst($order->status) }}</span>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $payTone }}">Payment: {{ ucfirst($order->payment_status) }}</span>
                            <span class="inline-flex items-center rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600">{{ \App\Support\PaymentMethods::label($order->payment_method) }}</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-medium text-violet-700 ring-1 ring-inset ring-violet-600/20" title="Where this order was placed from">
                                <flux:icon.globe-alt class="size-3.5" /> {{ $order->sourceLabel() }}
                            </span>
                            @if ($order->cashier)
                                <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600" title="Cashier"><flux:icon.user class="size-3.5" /> {{ $order->cashier->name }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Order total</p>
                        <p class="text-2xl font-bold text-zinc-900 tabular-nums">{{ number_format((float) $order->total, 2) }} <span class="text-sm font-semibold text-zinc-500">{{ $order->currency }}</span></p>
                        <p class="text-xs text-zinc-400">{{ $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $order->items->sum('quantity')) }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 border-t border-zinc-100 bg-zinc-50/50 p-6 sm:grid-cols-2">
                    <div class="flex gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600"><flux:icon.user class="size-5" /></span>
                        <div class="min-w-0">
                            <h3 class="text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Customer</h3>
                            <p class="text-sm font-medium text-zinc-800">{{ $order->customer_name }}</p>
                            <a href="mailto:{{ $order->customer_email }}" class="block truncate text-sm text-zinc-500 hover:text-indigo-600">{{ $order->customer_email }}</a>
                            <a href="tel:{{ $order->customer_phone }}" class="block text-sm text-zinc-500 hover:text-indigo-600">{{ $order->customer_phone }}</a>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600"><flux:icon.map-pin class="size-5" /></span>
                        <div class="min-w-0">
                            <h3 class="text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Shipping Address</h3>
                            <p class="text-sm text-zinc-800 whitespace-pre-line">{{ $order->shipping_address ?: '—' }}</p>
                        </div>
                    </div>
                </div>

                @if ($order->notes)
                    <div class="flex gap-3 border-t border-zinc-100 bg-amber-50/40 p-6">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600"><flux:icon.chat-bubble-left class="size-5" /></span>
                        <div class="min-w-0">
                            <h3 class="text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Customer Note</h3>
                            <p class="text-sm text-zinc-700 whitespace-pre-line">{{ $order->notes }}</p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Who sent this buyer here. Its own card rather than a fourth field
                 in the grid above, because it is absent on most orders and reads
                 as one more thing the customer typed. --}}
            @if ($order->referrer)
                <x-admin-section-card icon="user-plus" title="Referred By" icon-color="bg-indigo-500/10 text-indigo-600">
                    <p class="text-sm text-zinc-800">
                        <span class="font-medium">{{ $order->referrer->name }}</span>
                        @if ($order->referrer->email)
                            <span class="block text-xs text-zinc-500">{{ $order->referrer->email }}</span>
                        @endif
                        <x-copy-text :text="$order->referrer->code" class="mt-1 font-mono text-xs text-indigo-600 inline-block">
                            {{ $order->referrer->code }}
                        </x-copy-text>
                    </p>
                </x-admin-section-card>
            @endif

            {{-- Items --}}
            <x-admin-section-card icon="shopping-bag" title="Items" body-class="">
                <table class="w-full divide-y divide-gray-200">
                    <thead>
                        <tr class="bg-zinc-50">
                            <th class="px-6 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Item</th>
                            <th class="px-6 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Warranty</th>
                            <th class="px-6 py-2.5 text-right text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Unit Price</th>
                            <th class="px-6 py-2.5 text-right text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Qty</th>
                            <th class="px-6 py-2.5 text-right text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-6 py-3 text-sm text-zinc-800">
                                    {{ $item->item_name }}
                                    @if ($item->sku)
                                        <span class="block text-xs font-mono text-zinc-400">{{ $item->sku }}</span>
                                    @endif
                                    @unless ($item->product)
                                        <span class="text-xs text-zinc-400">(product removed)</span>
                                    @endunless
                                </td>
                                <td class="px-6 py-3 text-sm text-zinc-600">
                                    @if ($item->product?->hasWarranty())
                                        @php
                                            $warrantyEnds = $order->created_at->copy()->addMonths($item->product->warranty_months);
                                            $daysLeft = (int) now()->startOfDay()->diffInDays($warrantyEnds->copy()->startOfDay(), false);
                                        @endphp
                                        <span class="block font-medium text-zinc-800">{{ $item->product->warranty_months }} {{ \Illuminate\Support\Str::plural('month', $item->product->warranty_months) }}</span>
                                        @if ($daysLeft >= 0)
                                            <span class="block text-xs text-emerald-600">{{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left</span>
                                        @else
                                            <span class="block text-xs text-red-600">Expired</span>
                                        @endif
                                        <span class="block text-xs text-zinc-400">{{ $order->created_at->format('d M Y') }} → {{ $warrantyEnds->format('d M Y') }}</span>
                                    @else
                                        <span class="text-zinc-400">Not applicable</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-sm text-zinc-600 text-right">{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="px-6 py-3 text-sm text-zinc-600 text-right">{{ $item->quantity }}</td>
                                <td class="px-6 py-3 text-sm font-medium text-zinc-900 text-right">{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="flex justify-end border-t border-zinc-100 bg-zinc-50/50 px-6 py-5">
                    <dl class="w-full max-w-xs space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-zinc-500">Subtotal</dt><dd class="font-medium tabular-nums text-zinc-900">{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                        @if ((float) $order->discount > 0)
                            <div class="flex justify-between"><dt class="text-zinc-500">Discount @if ($order->coupon_code)<span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 font-mono text-[11px] text-emerald-700">{{ $order->coupon_code }}</span>@endif</dt><dd class="font-medium tabular-nums text-emerald-600">&minus; {{ number_format((float) $order->discount, 2) }}</dd></div>
                        @endif
                        @if ((float) $order->vat_amount > 0)
                            <div class="flex justify-between"><dt class="text-zinc-500">@if ($order->vat_rate !== null){{ $order->vat_rate }}% @endif{{ \App\Models\Setting::vatLabel() }}</dt><dd class="font-medium tabular-nums text-zinc-900">{{ number_format((float) $order->vat_amount, 2) }}</dd></div>
                        @endif
                        @if ((float) $order->shipping_cost > 0)
                            <div class="flex justify-between"><dt class="text-zinc-500">Shipping @if ($order->shipping_method)<span class="text-zinc-400">({{ $order->shipping_method }})</span>@endif</dt><dd class="font-medium tabular-nums text-zinc-900">{{ number_format((float) $order->shipping_cost, 2) }}</dd></div>
                        @endif
                        @if ((float) $order->extra_charge > 0)
                            <div class="flex justify-between"><dt class="text-zinc-500">Extra charge</dt><dd class="font-medium tabular-nums text-zinc-900">{{ number_format((float) $order->extra_charge, 2) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-zinc-200 pt-3 text-base"><dt class="font-bold text-zinc-900">Total</dt><dd class="font-bold tabular-nums text-zinc-900">{{ number_format((float) $order->total, 2) }} {{ $order->currency }}</dd></div>
                    </dl>
                </div>
            </x-admin-section-card>

            {{-- Transactions --}}
            <x-admin-section-card icon="banknotes" title="Transactions" icon-color="bg-emerald-500/10 text-emerald-600" body-class="">
                <table class="w-full divide-y divide-gray-200">
                    <thead>
                        <tr class="bg-zinc-50">
                            <th class="px-6 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Reference</th>
                            <th class="px-6 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Method</th>
                            <th class="px-6 py-2.5 text-right text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Paid At</th>
                            <th class="px-6 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($order->transactions as $transaction)
                            <tr>
                                <td class="px-6 py-3 font-mono text-xs text-zinc-700">
                                    {{ $transaction->reference }}
                                    @if (! empty($transaction->meta['trx_id']))
                                        <span class="mt-1 block text-zinc-900">TrxID: <strong>{{ $transaction->meta['trx_id'] }}</strong></span>
                                        <span class="block text-zinc-500">From: {{ $transaction->meta['payer_number'] ?? '—' }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-sm text-zinc-600">{{ \App\Support\PaymentMethods::label($transaction->payment_method) }}</td>
                                <td class="px-6 py-3 text-sm text-zinc-900 text-right">{{ number_format((float) $transaction->amount, 2) }}</td>
                                <td class="px-6 py-3 text-sm">
                                    @php
                                        $trTone = match ($transaction->status) {
                                            'success' => 'bg-green-50 text-green-700 ring-green-600/20',
                                            'failed' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                                            default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $trTone }}">{{ ucfirst($transaction->status) }}</span>
                                </td>
                                <td class="px-6 py-3 text-xs text-zinc-500">{{ $transaction->paid_at?->toDisplay() ?? '—' }}</td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
                                    @if ($mayUpdate && \App\Support\PaymentMethods::isManual($transaction->payment_method) && $transaction->status === 'pending')
                                        <flux:button size="xs" variant="primary" wire:click="approveTransaction({{ $transaction->id }})" wire:confirm="Mark this payment as received?">Approve</flux:button>
                                        <flux:button size="xs" variant="danger" wire:click="rejectTransaction({{ $transaction->id }})" wire:confirm="Reject this payment?">Reject</flux:button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-zinc-500">No transactions yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-admin-section-card>
        </div>

        {{-- Sidebar: status update --}}
        @if ($mayUpdate)
        <div class="w-full lg:w-[320px] shrink-0 space-y-4">
            <x-admin-section-card icon="pencil-square" title="Update Order" icon-color="bg-indigo-500/10 text-indigo-600">
                <flux:field>
                    <flux:label>Fulfillment Status</flux:label>
                    <flux:select wire:model="status">
                        @foreach (\App\Models\Order::STATUSES as $s)
                            <flux:select.option value="{{ $s }}"
                                :disabled="$s === 'cancelled' && $order->status !== 'cancelled' && ! $order->canBeCancelled()">
                                {{ ucfirst($s) }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                    @if ($order->status !== 'cancelled' && ! $order->canBeCancelled())
                        <p class="text-xs text-zinc-400">This order can no longer be cancelled — it has already reached "{{ $order->status }}".</p>
                    @endif
                    <flux:error name="status" />
                </flux:field>

                <flux:field>
                    <flux:label>Payment Status</flux:label>
                    <flux:select wire:model="paymentStatus">
                        @foreach (\App\Models\Order::PAYMENT_STATUSES as $s)
                            <flux:select.option value="{{ $s }}" :disabled="$s === 'refunded' && $order->payment_status !== 'refunded' && ! $mayRefund">{{ ucfirst($s) }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="paymentStatus" />
                </flux:field>

                <flux:button size="sm" variant="primary" wire:click="updateStatus" wire:loading.attr="disabled" class="w-full">
                    Save Changes
                </flux:button>
            </x-admin-section-card>

            {{-- Manual adjustment: discount subtracts, extra charge adds; total recalculated. --}}
            <x-admin-section-card icon="receipt-percent" title="Adjust Total" icon-color="bg-amber-500/10 text-amber-600" collapsible collapsed>
                @if (in_array($order->status, ['delivered', 'cancelled'], true) || $order->payment_status === 'paid')
                    <p class="text-sm text-zinc-500">The total can only be changed while the order is unpaid and not delivered or cancelled.</p>
                @else
                    <flux:field>
                        <flux:label>Type</flux:label>
                        <flux:select wire:model="adjustType">
                            <flux:select.option value="discount">Discount (subtract)</flux:select.option>
                            <flux:select.option value="charge">Extra charge (add)</flux:select.option>
                        </flux:select>
                    </flux:field>

                    <flux:field>
                        <flux:label>Amount ({{ $order->currency }})</flux:label>
                        <flux:input type="number" step="0.01" min="0" wire:model="adjustAmount" placeholder="e.g. 100" />
                        <flux:error name="adjustAmount" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Reason (optional)</flux:label>
                        <flux:input wire:model="adjustNote" placeholder="e.g. Loyal customer" />
                    </flux:field>

                    <flux:button size="sm" variant="primary" wire:click="applyAdjustment" wire:loading.attr="disabled" wire:confirm="Apply this change to the order total?" class="w-full">
                        Apply
                    </flux:button>
                @endif
            </x-admin-section-card>

            {{-- Delivery boy — only customer accounts flagged in Admin → Users.
                 The rider sees this order at the delivery portal and marks it
                 delivered with the OTP emailed to the customer. --}}
            <x-admin-section-card icon="truck" title="Delivery Boy" icon-color="bg-emerald-500/10 text-emerald-600" collapsible collapsed>
                @if ($order->status === 'delivered')
                    <p class="text-sm text-zinc-700">
                        Delivered by <span class="font-medium">{{ $order->deliveryBoy?->name ?? '—' }}</span>
                        @if ($order->delivered_at)
                            <span class="block text-xs text-zinc-400">{{ $order->delivered_at->toDisplay() }}</span>
                        @endif
                    </p>
                @elseif ($order->status === 'cancelled')
                    <p class="text-sm text-zinc-500">Cancelled orders can't be assigned.</p>
                @else
                    <flux:field>
                        <flux:select wire:model="deliveryBoyId">
                            <flux:select.option value="">— Not assigned —</flux:select.option>
                            @foreach ($deliveryBoys as $rider)
                                <flux:select.option value="{{ $rider->id }}">{{ $rider->name }} ({{ $rider->email }})</flux:select.option>
                            @endforeach
                        </flux:select>
                        @if ($deliveryBoys->isEmpty())
                            <p class="text-xs text-zinc-400">No delivery boys yet — mark a customer account as one in Users.</p>
                        @endif
                        <flux:error name="deliveryBoyId" />
                    </flux:field>

                    <flux:button size="sm" variant="primary" wire:click="assignDeliveryBoy" wire:loading.attr="disabled" class="w-full">
                        Assign
                    </flux:button>
                @endif
            </x-admin-section-card>
        </div>
        @endif

    </div>
</div>
