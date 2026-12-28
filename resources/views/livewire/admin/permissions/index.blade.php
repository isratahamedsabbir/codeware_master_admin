@push('page-header-actions')
    {{-- Plain onclick, not wire:click — this button is rendered by the layout's
         header (outside this Livewire component's own DOM root via @push/@stack),
         so wire:click has no component to route to. Livewire.dispatch() works
         regardless of DOM position; see the #[On(...)] listener in Index.php. --}}
    <flux:button variant="ghost" size="sm" icon="plus" onclick="Livewire.dispatch('open-permission-create-modal')">New permission</flux:button>
@endpush

<div class="space-y-4">

    {{-- Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([
            ['Permissions', $stats['total'], 'key', 'bg-indigo-50 text-indigo-600'],
            ['Modules', $stats['modules'], 'squares-2x2', 'bg-sky-50 text-sky-600'],
            ['Given to a role', $stats['used'], 'check-badge', 'bg-emerald-50 text-emerald-600'],
            ['Not used yet', $stats['unused'], 'minus-circle', 'bg-amber-50 text-amber-600'],
        ] as [$label, $value, $icon, $tone])
            <div class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800/40">
                <span class="size-10 shrink-0 rounded-lg flex items-center justify-center {{ $tone }}">
                    <flux:icon :icon="$icon" class="size-5" />
                </span>
                <span>
                    <span class="block text-xl font-bold leading-6 tabular-nums text-zinc-900 dark:text-zinc-100">{{ $value }}</span>
                    <span class="block text-xs text-zinc-500">{{ $label }}</span>
                </span>
            </div>
        @endforeach
    </div>

    {{-- Search --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-800/40">
        <flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass" size="sm"
            placeholder="Search permissions…" aria-label="Search permissions" class="w-full sm:max-w-sm" />
        <p class="text-xs text-zinc-500">
            {{ $modules->sum->count() }} of {{ $stats['total'] }} shown. To give or remove them, edit a
            <a href="{{ route('admin.roles') }}" wire:navigate class="text-primary hover:underline">role</a>.
        </p>
    </div>

    {{-- One card per module --}}
    @if ($modules->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 bg-white px-6 py-16 text-center dark:border-zinc-700 dark:bg-zinc-800/40">
            <flux:icon.lock-closed class="mx-auto mb-3 size-10 text-zinc-300" />
            <p class="text-sm text-zinc-600">No permissions found.</p>
        </div>
    @else
        <div class="columns-1 md:columns-2 xl:columns-3 gap-4">
            @foreach ($modules as $module => $permissions)
                <section wire:key="module-{{ \Illuminate\Support\Str::slug($module) }}"
                    class="mb-4 break-inside-avoid overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/40">
                    <header class="flex items-center justify-between gap-2 border-b border-zinc-100 bg-zinc-50 px-4 py-2.5 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <h2 class="truncate text-sm font-semibold capitalize text-zinc-800 dark:text-zinc-100">{{ $module }}</h2>
                        <div class="flex shrink-0 items-center gap-1.5">
                            @unless (in_array($module, $enforced, true))
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-600"
                                    title="These screens are open to the admin role only, so giving this to a role changes nothing yet.">Admin only</span>
                            @endunless
                            <span class="rounded-full border border-zinc-200 bg-white px-2 text-[11px] font-semibold tabular-nums text-zinc-500 dark:border-zinc-600 dark:bg-zinc-900">{{ $permissions->count() }}</span>
                        </div>
                    </header>

                    <ul class="divide-y divide-zinc-100 dark:divide-zinc-700">
                        @foreach ($permissions as $permission)
                            @php $verb = \Illuminate\Support\Str::before($permission->name, ' '); @endphp
                            <li wire:key="permission-{{ $permission->id }}" class="flex items-center gap-3 px-4 py-2 hover:bg-zinc-50/70 dark:hover:bg-zinc-800/60">
                                <span @class([
                                    'w-16 shrink-0 rounded-md px-1.5 py-0.5 text-center text-[11px] font-semibold capitalize truncate',
                                    match ($verb) {
                                        'view' => 'bg-sky-50 text-sky-700',
                                        'create' => 'bg-emerald-50 text-emerald-700',
                                        'update' => 'bg-amber-50 text-amber-700',
                                        'delete' => 'bg-red-50 text-red-700',
                                        default => 'bg-indigo-50 text-indigo-700',
                                    },
                                ])>{{ $verb }}</span>
                                <span class="min-w-0 flex-1 truncate font-mono text-xs text-zinc-700 dark:text-zinc-300"
                                    title="{{ $permission->name }} · Created by {{ $permission->creator?->name ?? '—' }}">{{ $permission->name }}</span>
                                @if ($permission->roles->isEmpty())
                                    <span class="shrink-0 text-[11px] text-zinc-400">No role</span>
                                @else
                                    <span class="inline-flex shrink-0 cursor-help items-center gap-1 text-[11px] font-medium text-zinc-500"
                                        title="{{ $permission->roles->pluck('name')->join(', ') }}">
                                        <flux:icon.users class="size-3.5" />
                                        {{ $permission->roles->count() }} {{ \Illuminate\Support\Str::plural('role', $permission->roles->count()) }}
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif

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

</div>
