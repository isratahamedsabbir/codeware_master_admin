@push('page-header-actions')
    {{-- Plain onclick, not wire:click — this button is rendered by the layout's
         header (outside this Livewire component's own DOM root via @push/@stack),
         so wire:click has no component to route to. Livewire.dispatch() works
         regardless of DOM position; see the #[On(...)] listener in Index.php. --}}
    <flux:button variant="ghost" size="sm" icon="plus" onclick="Livewire.dispatch('open-permission-create-modal')">New permission</flux:button>
@endpush

@php
    $locked = $role?->name === 'admin';
@endphp

<div class="space-y-4"
    x-data="{
        get dirty() { return JSON.stringify([...$wire.selected].sort()) !== JSON.stringify([...$wire.saved].sort()) },
        has(names) { return names.every(n => $wire.selected.includes(n)) },
        flip(names) {
            $wire.selected = this.has(names)
                ? $wire.selected.filter(n => ! names.includes(n))
                : [...new Set([...$wire.selected, ...names])];
        },
    }">

    <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800/40">
        <div class="p-5">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($roles as $item)
                    @php $active = $item->id === $roleId; @endphp
                    <button type="button" wire:key="role-{{ $item->id }}"
                        x-on:click="if (! dirty || confirm('You have unsaved changes. Leave them?')) $wire.selectRole({{ $item->id }})"
                        aria-pressed="{{ $active ? 'true' : 'false' }}"
                        @class([
                            'flex cursor-pointer items-center gap-3 rounded-xl border p-3 text-left transition',
                            'border-primary bg-primary text-white shadow-md' => $active,
                            'border-zinc-200 text-zinc-700 hover:-translate-y-0.5 hover:border-primary hover:shadow-sm dark:border-zinc-700 dark:text-zinc-300' => ! $active,
                        ])>
                        <span @class([
                            'flex size-9 shrink-0 items-center justify-center rounded-lg text-sm font-bold uppercase',
                            'bg-white/20 text-white' => $active,
                            'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200' => ! $active,
                        ])>{{ \Illuminate\Support\Str::substr($item->name, 0, 1) }}</span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold capitalize">{{ str_replace(['-', '_'], ' ', $item->name) }}</span>
                            <span @class(['flex items-center gap-1.5 text-xs', 'text-white/80' => $active, 'text-zinc-500' => ! $active])>
                                <span @class(['size-1.5 shrink-0 rounded-full', 'bg-amber-400' => $item->status === 'inactive', 'bg-emerald-400' => $item->status !== 'inactive'])></span>
                                {{ $item->status === 'inactive' ? 'Switched off' : 'Active' }}
                            </span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @if ($modules->isEmpty() && $adminOnly->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800/40">
            No permissions found.
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach ($modules as $module => $group)
            @php $names = $group['items']->pluck('name')->all(); @endphp
            <section wire:key="module-{{ $roleId }}-{{ \Illuminate\Support\Str::slug($module) }}"
                class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/40">
                <header class="flex items-center justify-between gap-2 border-b border-zinc-100 px-4 py-3 dark:border-zinc-700">
                    <h3 class="truncate text-sm font-bold capitalize text-zinc-800 dark:text-zinc-100">{{ $module }}</h3>
                    @unless ($locked)
                        <button type="button" x-on:click="flip(@js($names))"
                            class="shrink-0 cursor-pointer text-xs font-semibold text-primary hover:underline"
                            x-text="has(@js($names)) ? 'Turn all off' : 'Turn all on'">Turn all on</button>
                    @endunless
                </header>
                <div class="py-1">
                    @foreach ($group['items'] as $item)
                        <label wire:key="switch-{{ $roleId }}-{{ \Illuminate\Support\Str::slug($item['name']) }}" title="{{ $item['name'] }}"
                            @class(['flex items-center justify-between gap-3 px-4 py-2 select-none', 'cursor-pointer hover:bg-zinc-50 dark:hover:bg-zinc-800/60' => ! $locked])>
                            <span class="text-sm text-zinc-700 dark:text-zinc-300">{{ $item['label'] }}</span>
                            <span class="relative inline-flex shrink-0">
                                @if ($locked)
                                    <input type="checkbox" class="peer sr-only" checked disabled aria-label="{{ $item['name'] }}">
                                @else
                                    <input type="checkbox" class="peer sr-only" wire:model="selected" value="{{ $item['name'] }}" aria-label="{{ $item['name'] }}">
                                @endif
                                <span class="h-6 w-11 rounded-full bg-zinc-200 transition peer-checked:bg-emerald-500 peer-disabled:opacity-60 peer-focus-visible:ring-2 peer-focus-visible:ring-primary dark:bg-zinc-700"></span>
                                <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @if ($adminOnly->isNotEmpty())
        <details class="rounded-xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/40">
            <summary class="cursor-pointer text-sm font-semibold text-zinc-600 dark:text-zinc-300">Admin-only screens ({{ $adminOnly->count() }}) — switching these on changes nothing</summary>
            <div class="mt-3 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-1">
                @foreach ($adminOnly as $module => $group)
                    <p class="text-xs text-zinc-500" wire:key="admin-only-{{ \Illuminate\Support\Str::slug($module) }}"
                        title="{{ $group['items']->pluck('name')->join(', ') }}">
                        <span class="font-semibold capitalize text-zinc-700 dark:text-zinc-300">{{ $module }}</span>:
                        {{ $group['items']->pluck('name')->join(', ') }}
                    </p>
                @endforeach
            </div>
        </details>
    @endif

    {{-- Save bar: appears only when something changed --}}
    @unless ($locked)
        <div x-show="dirty" x-cloak x-transition
            class="sticky bottom-0 z-10 flex flex-wrap items-center justify-between gap-3 rounded-t-xl border border-zinc-200 bg-white px-4 py-3 shadow-[0_-4px_12px_rgba(0,0,0,0.08)] dark:border-zinc-700 dark:bg-zinc-900">
            <span class="text-sm font-medium text-amber-700">You have unsaved changes.</span>
            <div class="flex items-center gap-2">
                <flux:button variant="ghost" size="sm" wire:click="discard">Undo</flux:button>
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                    class="admin-btn-save inline-flex h-8 cursor-pointer items-center rounded-lg border-none px-5 text-sm font-medium text-white disabled:opacity-60">
                    Save changes
                </button>
            </div>
        </div>
    @endunless

    {{-- Create Modal --}}
    <flux:modal name="permission-create" class="md:w-96"
        x-on:open-modal.window="if ($event.detail.name === 'permission-create') $flux.modal('permission-create').show()"
        x-on:close-modal.window="if ($event.detail.name === 'permission-create') $flux.modal('permission-create').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-indigo-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </div>
                <flux:heading>New permission</flux:heading>
            </div>
            <flux:field>
                <flux:label>Permission name <span class="text-red-500 ml-0.5">*</span><x-field-hint text='Saved in lowercase, e.g. <span class="font-mono">Export Reports</span> becomes <span class="font-mono">export-reports</span>' /></flux:label>
                <flux:input wire:model="newName" placeholder="e.g. export reports" />
                <flux:error name="newName" />
            </flux:field>
            <div class="flex gap-2 pt-1">
                <button wire:click="create"
                    class="admin-btn-save inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white transition-colors border-none cursor-pointer">
                    Create
                </button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    @include('partials._admin-confirm-password')
</div>
