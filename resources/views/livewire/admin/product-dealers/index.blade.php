{{-- A single root element wraps the whole file (Livewire requires exactly
     one) — the page heading below and the card after it used to be two
     top-level sibling divs, which meant only one of them was actually
     inside Livewire's tracked root and the other silently stopped updating
     after the first render. --}}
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
        @include('partials._admin-breadcrumbs', ['routeName' => 'admin.product-dealers'])
    </div>
    <div class="flex items-center gap-2 shrink-0">

        {{-- .page-header-actions restores the solid blue "primary action"
             look these buttons had when they lived in @push('page-header-actions')
             (see resources/css/app.css). --}}
        <div class="page-header-actions flex items-center gap-2 shrink-0">
            @can('access-admin-system')
                <flux:button variant="ghost" size="sm" icon="cog-6-tooth" x-on:click="$dispatch('open-modal', { name: 'dealer-url-settings' })" square title="Settings" aria-label="Settings"></flux:button>
            @endcan
            <flux:button variant="ghost" size="sm" icon="plus" href="{{ route('admin.product-dealers.create') }}" wire:navigate square title="New dealer" aria-label="New dealer"></flux:button>
        </div>
    </div>
</div>

<div class="bg-white rounded-[5px] shadow-sm overflow-hidden">

    {{-- Header --}}
    <div class="flex items-center gap-3 p-4 flex-wrap">
        <x-per-page-select :options="$this->perPageOptions()" />
        {{-- Search --}}
        {{-- Bulk actions sit at the right of the toolbar, before the export/import and search controls. --}}
        <div class="ml-auto flex items-center gap-2">
        @if (count($selectedIds) > 0)
                {{-- Not wrapped in .page-header-actions (see below) — that class
                     forces every button inside it to the solid blue "primary
                     action" look (resources/css/app.css), which would swallow
                     Delete's red/danger and Export's outline styling. --}}
                <flux:button variant="danger" size="sm" icon="trash" wire:click="confirmBulkDelete" square title="Delete ({{ count($selectedIds) }})" aria-label="Delete ({{ count($selectedIds) }})"></flux:button>
                <flux:button variant="outline" size="sm" icon="arrow-down-tray" href="{{ route('admin.product-dealers.export', ['ids' => $selectedIds]) }}" square title="Export ({{ count($selectedIds) }})" aria-label="Export ({{ count($selectedIds) }})"></flux:button>
            @endif
        </div>
        <div class="relative max-w-xs">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-zinc-600" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search dealers…"
                class="w-full pl-9 pr-3 py-2 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition-all" />
        </div>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <div class="border border-zinc-100 rounded-lg">
            <table class="w-full divide-y divide-gray-200" style="table-layout:fixed">
                <colgroup>
                    <col style="width:8%">
                    <col style="width:10%">
                    <col style="width:37%">
                    <col style="width:20%">
                    <col style="width:20%">
                </colgroup>
                <thead>
                    <tr class="bg-zinc-50">
                        <th class="px-2 py-2.5 text-center text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider w-8 admin-id-column">#</th>
                        <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Logo</th>
                        <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Status</th>
                        <th class="sticky right-0 z-10 bg-zinc-50 border-l border-zinc-100 px-4 py-2.5 text-center text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($productDealers as $dealer)
                        <tr wire:key="dealer-{{ $dealer->id }}"
                            class="group/row hover:bg-indigo-50/30 transition-colors cursor-default {{ in_array($dealer->id, $selectedIds, true) ? 'bg-indigo-50 ring-1 ring-inset ring-indigo-300' : '' }}"
                            @contextmenu.prevent="$el.querySelector('[data-actions-trigger]')?.click()"
                            @click="if ($event.ctrlKey || $event.metaKey) { $event.preventDefault(); $wire.toggleSelect({{ $dealer->id }}) }">

                            {{-- ID --}}
                            <td class="px-2 py-2 text-center text-xs text-zinc-500">
                                <x-copy-text :text="$dealer->id" class="text-xs text-zinc-500">{{ $dealer->id }}</x-copy-text>
                            </td>

                            {{-- Logo --}}
                            <td class="px-4 py-2">
                                @if ($dealer->logo)
                                    <img src="{{ $dealer->logo }}" alt="{{ $dealer->name }}" class="h-8 w-8 rounded-md object-cover border border-zinc-200" />
                                @else
                                    <div class="h-8 w-8 rounded-md bg-zinc-100 flex items-center justify-center text-zinc-300">
                                        <flux:icon.briefcase class="size-4" />
                                    </div>
                                @endif
                            </td>

                            {{-- Name --}}
                            <td class="px-4 py-2">
                                <div class="font-medium text-zinc-900 text-sm leading-snug">
                                    <x-truncate :text="$dealer->name" />
                                </div>
                            </td>

                            {{-- Status --}}
                            <td class="px-4 py-2">
                                @if ($dealer->status === 'active')
                                    <button type="button" wire:click="toggleStatus({{ $dealer->id }})"
                                        aria-label="Deactivate"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-600 border border-green-200 cursor-pointer hover:bg-green-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        Active
                                    </button>
                                @else
                                    <button type="button" wire:click="toggleStatus({{ $dealer->id }})"
                                        aria-label="Activate"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-600 border border-red-200 cursor-pointer hover:bg-red-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Inactive
                                    </button>
                                @endif
                            </td>

                            {{-- Actions — disabled while a bulk selection is active, so the
                                 per-row actions can't conflict with the bulk toolbar above. --}}
                            <td class="sticky right-0 z-10 bg-white group-hover/row:bg-indigo-100 border-l border-zinc-100 px-4 py-2">
                                @php $bulkActive = count($selectedIds) > 0; @endphp
                                <x-admin-row-actions :actions="[
                                    ['href' => route('admin.product-dealers.edit', $dealer->id), 'icon' => 'pencil', 'label' => 'Edit', 'color' => 'primary', 'disabled' => $bulkActive],
                                    ['wireClick' => 'confirmDelete(' . $dealer->id . ')', 'icon' => 'trash', 'label' => 'Delete', 'color' => 'rose-500', 'disabled' => $bulkActive],
                                ]" />
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <flux:icon.briefcase class="w-10 h-10 text-zinc-200 mx-auto mb-3" />
                                <p class="text-sm text-zinc-600">No dealers found.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="px-6 py-3">
        {{ $productDealers->links() }}
    </div>

    {{-- Delete Modal --}}
    <flux:modal name="product-dealer-delete" class="md:w-80"
        x-on:open-modal.window="if ($event.detail.name === 'product-dealer-delete') $flux.modal('product-dealer-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'product-dealer-delete') $flux.modal('product-dealer-delete').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-red-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    </svg>
                </div>
                <flux:heading>Delete dealer?</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">
                This action cannot be undone. Products already assigned to this dealer keep their product record — they just lose the dealer association.
            </flux:text>
            <div class="flex gap-2 pt-1">
                <button wire:click="delete"
                    class="inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700 transition-colors border-none cursor-pointer">
                    Delete
                </button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    {{-- Bulk Delete Modal --}}
    <flux:modal name="product-dealer-bulk-delete" class="md:w-80"
        x-on:open-modal.window="if ($event.detail.name === 'product-dealer-bulk-delete') $flux.modal('product-dealer-bulk-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'product-dealer-bulk-delete') $flux.modal('product-dealer-bulk-delete').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-red-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    </svg>
                </div>
                <flux:heading>Delete {{ count($selectedIds) }} {{ \Illuminate\Support\Str::plural('dealer', count($selectedIds)) }}?</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">
                This action cannot be undone. Products already assigned to these dealers keep their product record — they just lose the dealer association.
            </flux:text>
            <div class="flex gap-2 pt-1">
                <button wire:click="bulkDelete"
                    class="inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700 transition-colors border-none cursor-pointer">
                    Delete
                </button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    {{-- Settings Modal — Dealer Portal URL. Whole block gated (not just the
         trigger button above) so the markup never reaches a staff response
         at all, regardless of whether it's shown. --}}
    @can('access-admin-system')
        <flux:modal name="dealer-url-settings" class="md:w-96"
            x-on:open-modal.window="if ($event.detail.name === 'dealer-url-settings') $flux.modal('dealer-url-settings').show()"
            x-on:close-modal.window="if ($event.detail.name === 'dealer-url-settings') $flux.modal('dealer-url-settings').close()">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                        <flux:icon.cog-6-tooth class="w-5 h-5 text-primary" />
                    </div>
                    <flux:heading>Dealer Portal Settings</flux:heading>
                </div>
                <flux:text class="text-sm text-zinc-500">
                    The subdomain dealer-assigned users are sent to when they log in — e.g. <span class="font-mono text-xs">https://dealer.codeware.com</span>. Changing this edits the live .env file and requires a matching DNS/hosts entry to already point at this server.
                </flux:text>
                <flux:field>
                    <flux:label>Dealer Portal URL</flux:label>
                    <flux:input wire:model="dealerUrl" placeholder="https://dealer.codeware.test" />
                    <flux:error name="dealerUrl" />
                </flux:field>
                <div class="flex gap-2 pt-1">
                    <flux:button size="sm" variant="primary" wire:click="saveDealerUrl" wire:loading.attr="disabled">
                        Save
                    </flux:button>
                    <flux:modal.close>
                        <flux:button size="sm" variant="ghost">Cancel</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcan

</div>

</div>
