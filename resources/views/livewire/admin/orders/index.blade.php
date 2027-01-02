{{-- A single root element wraps the whole file (Livewire requires exactly
     one) — the card below and the "send-custom-email" modal at the end of
     this file used to be two top-level sibling elements, which meant only
     one of them was actually inside Livewire's tracked root and the other
     silently stopped updating after the first render. --}}
<div>

    {{-- Page heading is rendered here (layouts.admin's own is disabled via
         hidePageHeading in Index::render()) rather than pushed into
         @stack('page-header-actions') like every other admin index page: that
         stack is flushed into the surrounding layout on the initial full-page
         load only, so content in it that depends on reactive Livewire state
         ($selectedIds) never updates again after a wire:click round trip. Being
         part of the component's own re-rendered template, this does. --}}
    <div class="mb-3 flex items-center justify-between gap-4 flex-wrap">
        <div>
            @include('partials._admin-breadcrumbs', ['routeName' => 'admin.orders'])
        </div>
        <div class="flex items-center gap-2 shrink-0">

            {{-- .page-header-actions gives this the same solid "primary action"
                 look as every other admin index page's header buttons
                 (see resources/css/app.css). --}}
            <div class="page-header-actions flex items-center gap-2 shrink-0">
                @if (\App\Support\AdminAccess::allowsRoute(auth()->user(), 'admin.reports.orders'))
                    <flux:button variant="ghost" size="sm" icon="chart-bar" href="{{ route('admin.reports.orders') }}" wire:navigate square title="Orders report" aria-label="Orders report"></flux:button>
                @endif
                @can('access-admin-system')
                    <flux:button variant="ghost" size="sm" icon="cog-6-tooth" x-on:click="$dispatch('open-modal', { name: 'cancellation-rule-settings' })" square title="Cancellation Rule" aria-label="Cancellation Rule"></flux:button>
                    <flux:button variant="ghost" size="sm" icon="bell" x-on:click="$dispatch('open-modal', { name: 'order-notification-settings' })" square title="Notifications" aria-label="Notifications"></flux:button>
                @endcan
                @if (\App\Support\AdminAccess::allowsRoute(auth()->user(), 'admin.orders.pos'))
                    <flux:button variant="ghost" size="sm" icon="plus" href="{{ route('admin.orders.pos') }}" wire:navigate square title="New sale (POS)" aria-label="New sale (POS)"></flux:button>
                @endif
            </div>
        </div>
    </div>

<div class="bg-white rounded-[5px] shadow-sm overflow-hidden">

    {{-- Filters --}}
    <div class="px-6 py-5 space-y-3">
        <div class="flex flex-col sm:flex-row gap-3">
            <x-per-page-select :options="$this->perPageOptions()" />

            <flux:select wire:model.live="statusFilter" class="sm:w-[170px]">
                <flux:select.option value="">All statuses</flux:select.option>
                @foreach (\App\Models\Order::STATUSES as $status)
                    <flux:select.option value="{{ $status }}">{{ ucfirst($status) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="paymentStatusFilter" class="sm:w-[170px]">
                <flux:select.option value="">All payment statuses</flux:select.option>
                @foreach (\App\Models\Order::PAYMENT_STATUSES as $status)
                    <flux:select.option value="{{ $status }}">{{ ucfirst($status) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="paymentMethodFilter" class="sm:w-[170px]">
                <flux:select.option value="">All payment methods</flux:select.option>
                @foreach (\App\Support\PaymentMethods::available() as $key => $label)
                    <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

            {{-- Bulk actions sit at the right of the toolbar, before the export/import and search controls. --}}
            <div class="ml-auto flex items-center gap-2">
            @if (count($selectedIds) > 0)
                    {{-- Orders is deliberately export-only — no bulk delete button. --}}
                    <flux:button variant="outline" size="sm" icon="arrow-down-tray" href="{{ route('admin.orders.export', ['ids' => $selectedIds]) }}" square title="Export ({{ count($selectedIds) }})" aria-label="Export ({{ count($selectedIds) }})"></flux:button>
                @endif
            </div>
            <div class="relative max-w-xs">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search order #, name, or email…" icon="magnifying-glass" />
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 sm:items-center">
            <x-date-range-picker :from="$fromDate" :to="$toDate" />

            <x-searchable-select
                model="productFilter"
                search="productSearch"
                :options="$this->productOptions()"
                :selected-value="$productFilter"
                :selected-label="$this->selectedProductLabel()"
                all-label="All Products"
                placeholder="Search products…"
            />

            <div class="flex items-center gap-1.5">
                <flux:input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="priceMin" placeholder="Min price" class="w-28" />
                <span class="text-zinc-400">–</span>
                <flux:input type="number" step="0.01" min="0" wire:model.live.debounce.500ms="priceMax" placeholder="Max price" class="w-28" />
            </div>

            <flux:button size="sm" variant="ghost" icon="arrow-down-tray" href="{{ route('admin.orders.export', $this->filters()) }}" class="sm:ml-auto">
                Export Filtered
            </flux:button>
            <flux:button size="sm" variant="ghost" wire:click="resetFilters">Reset</flux:button>
        </div>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <div class="border-y border-zinc-200">
            <table class="w-full divide-y divide-gray-200">
                <colgroup>
                    <col style="width:3%">
                    <col style="width:21%">
                    <col class="hidden lg:table-column" style="width:6%">
                    <col style="width:10%">
                    <col style="width:10%">
                    <col style="width:10%">
                    <col class="hidden lg:table-column" style="width:9%">
                    <col class="hidden lg:table-column" style="width:9%">
                    <col class="hidden lg:table-column" style="width:12%">
                    <col style="width:10%">
                </colgroup>
                <thead>
                    <tr class="bg-zinc-50/80 border-b border-zinc-200">
                        <th class="px-2 py-3 text-center text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider w-8"></th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Customer</th>
                        <th class="hidden lg:table-cell px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Items</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Total</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Payment</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Status</th>
                        <th class="hidden lg:table-cell px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Source</th>
                        <th class="hidden lg:table-cell px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Ref</th>
                        <th class="hidden lg:table-cell px-4 py-3 text-left text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Placed</th>
                        <th class="sticky right-0 z-10 bg-zinc-50 border-l border-zinc-100 px-4 py-3 text-center text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($orders as $order)
                        <tr wire:key="order-{{ $order->id }}"
                            class="group/row hover:bg-indigo-50/30 transition-colors {{ in_array($order->id, $selectedIds, true) ? 'bg-indigo-50/50' : '' }}"
                            @click="if ($event.ctrlKey || $event.metaKey) { $event.preventDefault(); $wire.toggleSelect({{ $order->id }}) }">
                            {{-- Expand toggle, small screens only, where columns are hidden. --}}
                            <td class="px-1 py-2 text-center">
                                <x-admin-row-expand-toggle class="lg:hidden" :expanded="$viewingId === $order->id"
                                    wire:click="{{ $viewingId === $order->id ? 'closeDetails' : 'viewDetails('.$order->id.')' }}" />
                            </td>

                            <td class="px-4 py-3">
                                @php
                                    $initials = collect(preg_split('/\s+/', trim($order->customer_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                                @endphp
                                <div class="flex items-center gap-3">
                                    <span class="hidden sm:flex size-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-600">{{ $initials ?: '?' }}</span>
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-semibold text-zinc-900 leading-tight"><x-truncate :text="$order->customer_name" /></div>
                                        <x-copy-text :text="$order->order_number" class="mt-0.5 block font-mono text-[11px] font-medium tracking-wide text-indigo-600 leading-tight">
                                            <x-truncate :text="$order->order_number" />
                                        </x-copy-text>
                                        <x-copy-text :text="$order->customer_email" class="block text-[11px] text-zinc-500 leading-tight">
                                            <x-truncate :text="$order->customer_email" />
                                        </x-copy-text>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden lg:table-cell px-4 py-3 text-sm text-zinc-600 tabular-nums">{{ $order->items_count }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold text-zinc-900 tabular-nums">{{ number_format((float) $order->total, 2) }} <span class="text-[11px] font-medium text-zinc-400">{{ $order->currency }}</span></td>
                            @php
                                $payTone = match ($order->payment_status) {
                                    'paid' => 'bg-green-50 text-green-700',
                                    'failed' => 'bg-rose-50 text-rose-700',
                                    'refunded' => 'bg-zinc-100 text-zinc-600',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                                $stTone = match ($order->status) {
                                    'delivered' => 'bg-green-50 text-green-700',
                                    'cancelled' => 'bg-rose-50 text-rose-700',
                                    'shipped' => 'bg-indigo-50 text-indigo-700',
                                    'processing' => 'bg-cyan-50 text-cyan-700',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <td class="px-4 py-3">
                                    <select wire:key="pay-{{ $order->id }}-{{ $order->payment_status }}" title="Change payment status" @disabled(! $mayUpdate)
                                        wire:change="setOrderField({{ $order->id }}, 'payment_status', $event.target.value)"
                                        class="rounded-full border-0 pl-3 pr-7 py-1 text-xs font-semibold cursor-pointer ring-1 ring-inset ring-black/5 focus:ring-2 focus:ring-indigo-300 {{ $payTone }}">
                                        @foreach (\App\Models\Order::PAYMENT_STATUSES as $opt)
                                            <option value="{{ $opt }}" @selected($opt === $order->payment_status) @disabled($opt === 'refunded' && $opt !== $order->payment_status && ! $mayRefund)>{{ ucfirst($opt) }}</option>
                                        @endforeach
                                    </select>
                            </td>
                            <td class="px-4 py-3">
                                    <select wire:key="st-{{ $order->id }}-{{ $order->status }}" title="Change order status" @disabled(! $mayUpdate)
                                        wire:change="setOrderField({{ $order->id }}, 'status', $event.target.value)"
                                        class="rounded-full border-0 pl-3 pr-7 py-1 text-xs font-semibold cursor-pointer ring-1 ring-inset ring-black/5 focus:ring-2 focus:ring-indigo-300 {{ $stTone }}">
                                        @foreach (\App\Models\Order::STATUSES as $opt)
                                            <option value="{{ $opt }}" @selected($opt === $order->status)>{{ ucfirst($opt) }}</option>
                                        @endforeach
                                    </select>
                            </td>
                            <td class="hidden lg:table-cell px-4 py-3">
                                <span class="inline-flex items-center whitespace-nowrap rounded-full bg-violet-50 px-2.5 py-1 text-xs font-medium text-violet-700 ring-1 ring-inset ring-violet-600/20">{{ $order->sourceLabel() }}</span>
                            </td>
                            <td class="hidden lg:table-cell px-4 py-3">
                                {{-- Who sent this buyer here. Em-dash rather than an
                                     empty cell, so a column of un-referred orders
                                     doesn't read as missing data. --}}
                                @if ($order->referrer)
                                    <div class="text-[12.5px] text-zinc-800 leading-[1.15]"><x-truncate :text="$order->referrer->name" /></div>
                                    <div class="leading-none">
                                        <x-copy-text :text="$order->referrer->code" class="font-mono text-[10.5px] text-indigo-600 font-medium tracking-wide block leading-none">
                                            <x-truncate :text="$order->referrer->code" />
                                        </x-copy-text>
                                    </div>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </td>
                            <td class="hidden lg:table-cell px-4 py-3 whitespace-nowrap">
                                <div class="text-[13px] text-zinc-800">{{ $order->created_at->format('d M Y') }}</div>
                                <div class="text-[11px] text-zinc-400">{{ $order->created_at->format('h:i A') }} · {{ $order->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="sticky right-0 z-10 bg-white group-hover/row:bg-indigo-100 border-l border-zinc-100 px-4 py-3">
                                <div class="flex items-center justify-center gap-1.5">
                                    <x-admin-row-actions :actions="[
                                        ['href' => route('admin.orders.show', $order->id), 'icon' => 'eye', 'label' => 'View', 'color' => 'primary', 'disabled' => count($selectedIds) > 0],
                                    ]" />

                                    {{-- One trigger, Admin/Customer sub-choice — a nested menu the
                                         shared row-actions dropdown doesn't support (it's a flat
                                         list), so this uses Flux's own dropdown/menu instead of a
                                         hand-rolled `absolute` one: this cell sits inside a
                                         horizontally-scrolling, sticky-column table, where a plain
                                         `position: absolute` popover gets clipped/misplaced by the
                                         scroll container. Flux's dropdown positions itself past that. --}}
                                    @if ($mayUpdate)
                                    <flux:dropdown position="bottom" align="end">
                                        <button type="button" aria-label="Resend email"
                                            @disabled(count($selectedIds) > 0)
                                            class="inline-flex items-center justify-center w-6 h-6 rounded border transition-all duration-150 {{ count($selectedIds) > 0 ? 'border-zinc-100 text-zinc-300 cursor-not-allowed' : 'border-cyan-500 text-cyan-500 hover:bg-cyan-500 hover:text-white cursor-pointer' }}">
                                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <rect x="2" y="4" width="20" height="16" rx="2" /><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                            </svg>
                                        </button>
                                        <flux:menu>
                                            <flux:menu.item wire:click="resendEmail({{ $order->id }}, 'admin')">Admin</flux:menu.item>
                                            <flux:menu.item wire:click="resendEmail({{ $order->id }}, 'customer')">Customer</flux:menu.item>
                                            <flux:menu.separator />
                                            <flux:menu.item wire:click="openCustomEmailFor({{ $order->id }})">Send Email</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @if ($viewingId === $order->id)
                            <x-admin-row-details colspan="10">
                                <x-admin-row-details.item label="Items">{{ $order->items_count }}</x-admin-row-details.item>
                                <x-admin-row-details.item label="Source">{{ $order->sourceLabel() }}</x-admin-row-details.item>
                                <x-admin-row-details.item label="Payment method">{{ \App\Support\PaymentMethods::label($order->payment_method) }}</x-admin-row-details.item>
                                <x-admin-row-details.item label="Payment status">{{ ucfirst($order->payment_status) }}</x-admin-row-details.item>
                                {{-- Repeat of the column above, for the small screens that
                                     hide it. --}}
                                <x-admin-row-details.item label="Referred by">
                                    @if ($order->referrer)
                                        {{ $order->referrer->name }} ({{ $order->referrer->code }})
                                    @else
                                        —
                                    @endif
                                </x-admin-row-details.item>
                                <x-admin-row-details.item label="Placed">{{ $order->created_at->toDisplay() }}</x-admin-row-details.item>
                            </x-admin-row-details>
                        @endif
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-16 text-center">
                                <flux:icon.shopping-bag class="w-10 h-10 text-zinc-200 mx-auto mb-3" />
                                <p class="text-sm font-medium text-zinc-700">No orders found</p>
                                <p class="mt-1 text-xs text-zinc-400">Try a different date range or clear the filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3">
        <p class="text-xs text-zinc-500">
            @if ($orders->total() > 0)
                Showing <span class="font-medium text-zinc-700">{{ $orders->firstItem() }}–{{ $orders->lastItem() }}</span> of <span class="font-medium text-zinc-700">{{ $orders->total() }}</span> orders
            @endif
        </p>
        {{ $orders->links() }}
    </div>

</div>

{{-- Send a one-off custom email --}}
<flux:modal name="send-custom-email" class="md:w-[480px]"
    x-on:open-modal.window="if ($event.detail.name === 'send-custom-email') $flux.modal('send-custom-email').show()">
    <div class="space-y-5">
        <flux:heading>{{ __('Send Email') }}</flux:heading>
        <flux:text class="text-sm text-zinc-500">
            {{ __('Sends a one-off email using whatever mail settings are currently saved. Pick a template to send with it, or leave it blank for a freeform email.') }}
        </flux:text>

        <div class="space-y-4">
            <flux:field>
                <flux:label>{{ __('Email') }}</flux:label>
                <flux:input type="email" wire:model="customEmailTo" placeholder="you@example.com" />
                <flux:error name="customEmailTo" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Template') }}</flux:label>
                <flux:select wire:model.live="customEmailTemplateKey">
                    <flux:select.option value="">{{ __('Custom email (no template)') }}</flux:select.option>
                    @foreach ($this->customEmailTemplates() as $template)
                        <flux:select.option value="{{ $template->key }}">{{ $template->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="customEmailTemplateKey" />
            </flux:field>

            @if ($customEmailTemplateKey !== '')
                <flux:field>
                    <flux:label>{{ __('Variables (JSON)') }}</flux:label>
                    <flux:textarea wire:model="customEmailVariables" rows="5" placeholder='{"name": "Rahim"}' class="font-mono text-xs" />
                    <flux:error name="customEmailVariables" />
                    <flux:description>{{ __('Values for the template placeholders. Pre-filled with the template\'s declared variables.') }}</flux:description>
                </flux:field>
            @else
                <flux:field>
                    <flux:label>{{ __('Subject') }}</flux:label>
                    <flux:input type="text" wire:model="customEmailSubject" placeholder="Subject" />
                    <flux:error name="customEmailSubject" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea wire:model="customEmailDescription" rows="6" placeholder="Message" />
                    <flux:error name="customEmailDescription" />
                </flux:field>
            @endif
        </div>

        <div class="flex gap-2 pt-1">
            <flux:button size="sm" variant="primary" wire:click="sendCustomEmail" wire:loading.attr="disabled" wire:target="sendCustomEmail">
                {{ __('Send Email') }}
            </flux:button>
        </div>
    </div>
</flux:modal>

{{-- Settings Modal — Cancellation Rule. Whole block gated (not just the
     trigger button above) so the markup never reaches a staff response
     at all, regardless of whether it's shown. --}}
@can('access-admin-system')
    <flux:modal name="cancellation-rule-settings" class="md:w-96"
        x-on:open-modal.window="if ($event.detail.name === 'cancellation-rule-settings') $flux.modal('cancellation-rule-settings').show()"
        x-on:close-modal.window="if ($event.detail.name === 'cancellation-rule-settings') $flux.modal('cancellation-rule-settings').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                    <flux:icon.cog-6-tooth class="w-5 h-5 text-primary" />
                </div>
                <flux:heading>Cancellation Rule</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">
                Once an order reaches this fulfillment status, it can no longer be set to "Cancelled" from the order page.
            </flux:text>
            <flux:field>
                <flux:label>Block cancellation once status reaches</flux:label>
                <flux:select wire:model="cancellationCutoffStatus">
                    @foreach (\App\Models\Order::FULFILLMENT_PROGRESSION as $s)
                        <flux:select.option value="{{ $s }}">{{ ucfirst($s) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="cancellationCutoffStatus" />
            </flux:field>
            <div class="flex gap-2 pt-1">
                <flux:button size="sm" variant="primary" wire:click="saveCancellationRule" wire:loading.attr="disabled">
                    Save
                </flux:button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
@endcan

{{-- Notifications — whether a new order is also sent to Telegram. A role="switch"
     button, not <flux:switch>: this page holds no checkbox until a bulk
     selection is active. --}}
@can('access-admin-system')
    <flux:modal name="order-notification-settings" class="md:w-96"
        x-on:open-modal.window="if ($event.detail.name === 'order-notification-settings') $flux.modal('order-notification-settings').show()"
        x-on:close-modal.window="if ($event.detail.name === 'order-notification-settings') $flux.modal('order-notification-settings').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                    <flux:icon.bell class="size-5 text-primary" />
                </div>
                <flux:heading>Notification settings</flux:heading>
            </div>

            <div class="flex items-center justify-between gap-4 rounded-lg border border-zinc-200 px-4 py-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-zinc-800">Send to Telegram</p>
                    <p class="text-xs text-zinc-500">
                        @if (! \App\Support\Telegram::configured())
                            Needs a bot token and chat ID first —
                            <a href="{{ route('admin.settings') }}" class="text-indigo-600 underline">open Settings</a>.
                        @elseif ($telegramEnabled)
                            Each new order is also sent to your Telegram chat.
                        @else
                            New orders are not sent to Telegram.
                        @endif
                    </p>
                </div>
                <button type="button" role="switch" aria-label="Send new orders to Telegram"
                    aria-checked="{{ $telegramEnabled ? 'true' : 'false' }}"
                    wire:click="toggleTelegram"
                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full transition-colors {{ $telegramEnabled ? 'bg-indigo-600' : 'bg-zinc-300' }}">
                    <span class="inline-block size-4 rounded-full bg-white shadow transition-transform {{ $telegramEnabled ? 'translate-x-4.5' : 'translate-x-0.5' }}"></span>
                </button>
            </div>

            <div class="flex justify-end">
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Close</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
@endcan

{{-- Create Order — an admin keys in an order for a customer. --}}
<flux:modal name="create-order" class="md:w-[720px] max-w-full"
    x-on:open-modal.window="if ($event.detail.name === 'create-order') $flux.modal('create-order').show()"
    x-on:close-modal.window="if ($event.detail.name === 'create-order') $flux.modal('create-order').close()">
    <div class="space-y-5">
        <flux:heading>Create Order</flux:heading>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <flux:field>
                <flux:label>Customer name</flux:label>
                <flux:input wire:model="newName" />
                <flux:error name="newName" />
            </flux:field>
            <flux:field>
                <flux:label>Email</flux:label>
                <flux:input type="email" wire:model="newEmail" />
                <flux:error name="newEmail" />
            </flux:field>
            <flux:field>
                <flux:label>Phone</flux:label>
                <flux:input wire:model="newPhone" />
                <flux:error name="newPhone" />
            </flux:field>
            <flux:field>
                <flux:label>Shipping address</flux:label>
                <flux:input wire:model="newAddress" />
                <flux:error name="newAddress" />
            </flux:field>
        </div>

        <div class="space-y-2">
            <flux:label>Products</flux:label>
            @foreach ($newItems as $i => $item)
                <div class="flex items-start gap-2" wire:key="new-item-{{ $i }}">
                    <div class="flex-1">
                        <flux:select wire:model="newItems.{{ $i }}.product_id">
                            <flux:select.option value="">Select product…</flux:select.option>
                            @foreach ($createProducts as $p)
                                <flux:select.option value="{{ $p->id }}">{{ $p->label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="newItems.{{ $i }}.product_id" />
                    </div>
                    <div class="w-24">
                        <flux:input type="number" min="1" wire:model="newItems.{{ $i }}.quantity" />
                        <flux:error name="newItems.{{ $i }}.quantity" />
                    </div>
                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeNewItem({{ $i }})" />
                </div>
            @endforeach
            <flux:error name="newItems" />
            <flux:button size="sm" variant="ghost" icon="plus" wire:click="addNewItem" square tooltip="Add product" aria-label="Add product" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <flux:field>
                <flux:label>Payment method</flux:label>
                <flux:select wire:model="newPaymentMethod">
                    <flux:select.option value="">Select…</flux:select.option>
                    @foreach (\App\Support\PaymentMethods::available() as $key => $label)
                        <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="newPaymentMethod" />
            </flux:field>
            <flux:field>
                <flux:label>Payment status</flux:label>
                <flux:select wire:model="newPaymentStatus">
                    @foreach (\App\Models\Order::PAYMENT_STATUSES as $s)
                        <flux:select.option value="{{ $s }}">{{ ucfirst($s) }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>
            <flux:field>
                <flux:label>Order status</flux:label>
                <flux:select wire:model="newStatus">
                    @foreach (\App\Models\Order::STATUSES as $s)
                        <flux:select.option value="{{ $s }}">{{ ucfirst($s) }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>
            <flux:field>
                <flux:label>Shipping method</flux:label>
                <flux:select wire:model="newShippingMethodId">
                    <flux:select.option value="">None</flux:select.option>
                    @foreach ($shippingMethods as $m)
                        <flux:select.option value="{{ $m->id }}">{{ $m->name }} ({{ $m->cost }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="newShippingMethodId" />
            </flux:field>
            <flux:field>
                <flux:label>Coupon code</flux:label>
                <flux:input wire:model="newCoupon" />
                <flux:error name="newCoupon" />
            </flux:field>
            <flux:field>
                <flux:label>Notes</flux:label>
                <flux:input wire:model="newNotes" />
            </flux:field>
        </div>

        <div class="flex gap-2 pt-1">
            <flux:button size="sm" variant="primary" wire:click="createOrder" wire:loading.attr="disabled" wire:target="createOrder">
                Create Order
            </flux:button>
            <flux:modal.close>
                <flux:button size="sm" variant="ghost">Cancel</flux:button>
            </flux:modal.close>
        </div>
    </div>
</flux:modal>

</div>
