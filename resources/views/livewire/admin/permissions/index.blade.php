@push('page-header-actions')
    {{-- Plain onclick, not wire:click — this button is rendered by the layout's
         header (outside this Livewire component's own DOM root via @push/@stack),
         so wire:click has no component to route to. Livewire.dispatch() works
         regardless of DOM position; see the #[On(...)] listener in Index.php. --}}
    <flux:button variant="ghost" size="sm" icon="plus" onclick="Livewire.dispatch('open-permission-create-modal')">New permission</flux:button>
@endpush

<div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800/40">

    {{-- Heading and totals --}}
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-100 px-5 py-4 dark:border-zinc-700">
        <div class="flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <flux:icon.key class="size-5" />
            </span>
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Permission matrix</h2>
                <p class="text-xs text-zinc-500">To give or remove a permission, edit a
                    <a href="{{ route('admin.roles') }}" wire:navigate class="text-primary hover:underline">role</a>.</p>
            </div>
        </div>
        <dl class="flex items-center divide-x divide-zinc-200 dark:divide-zinc-700">
            @foreach (['Permissions' => $stats['total'], 'Modules' => $stats['modules'], 'In use' => $stats['used'], 'Unused' => $stats['unused']] as $label => $value)
                <div class="px-4 text-center last:pr-0">
                    <dd class="text-lg font-bold leading-6 tabular-nums text-zinc-900 dark:text-zinc-100">{{ $value }}</dd>
                    <dt class="text-[11px] text-zinc-500">{{ $label }}</dt>
                </div>
            @endforeach
        </dl>
    </div>

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 px-5 py-3">
        <flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass" size="sm"
            placeholder="Search permissions…" aria-label="Search permissions" class="w-full sm:max-w-xs" />

        <div class="inline-flex rounded-lg bg-zinc-100 p-0.5 dark:bg-zinc-900">
            @foreach (['all' => 'All', 'used' => 'In use', 'unused' => 'Unused'] as $value => $label)
                <button type="button" wire:click="$set('filter', '{{ $value }}')" @class([
                    'cursor-pointer rounded-md px-3 py-1 text-xs font-semibold transition',
                    'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $filter === $value,
                    'text-zinc-500 hover:text-zinc-800' => $filter !== $value,
                ])>{{ $label }}</button>
            @endforeach
        </div>

        <select wire:model.live="role" aria-label="Look at one role"
            class="cursor-pointer rounded-lg border border-zinc-200 bg-white py-1.5 pl-3 pr-8 text-xs font-medium capitalize text-zinc-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:ml-auto dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
            <option value="">All roles</option>
            @foreach ($roles as $name)
                <option value="{{ $name }}">{{ $name }}</option>
            @endforeach
        </select>
    </div>

    {{-- Matrix --}}
    <div class="overflow-x-auto" wire:loading.class="opacity-60">
        <table class="w-full min-w-[720px] text-sm">
            <thead class="border-y border-zinc-200 bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:border-zinc-700 dark:bg-zinc-900/60">
                <tr>
                    <th class="px-5 py-2.5 text-left">Module</th>
                    @foreach ($verbs as $verb)
                        <th class="w-28 px-3 py-2.5 text-center">{{ $verb }}</th>
                    @endforeach
                    <th class="px-5 py-2.5 text-left">Other</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                @forelse ($rows as $module => $row)
                    <tr wire:key="module-{{ \Illuminate\Support\Str::slug($module) }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/60">
                        <td class="whitespace-nowrap px-5 py-2.5">
                            <span class="font-semibold capitalize text-zinc-800 dark:text-zinc-100">{{ $module }}</span>
                            @unless (in_array($module, $enforced, true))
                                <span class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-600"
                                    title="These screens are open to the admin role only, so giving this to a role changes nothing yet.">Admin only</span>
                            @endunless
                        </td>
                        @foreach ($verbs as $verb)
                            <td class="px-3 py-2.5 text-center">
                                @if ($permission = $row['verbs']->get($verb))
                                    @include('livewire.admin.permissions.partials._cell', ['permission' => $permission, 'label' => null])
                                @else
                                    <span class="text-zinc-300 dark:text-zinc-600">–</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="px-5 py-2.5">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($row['other'] as $verb => $permission)
                                    @include('livewire.admin.permissions.partials._cell', ['permission' => $permission, 'label' => $verb])
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($verbs) + 2 }}" class="px-6 py-16 text-center">
                            <flux:icon.lock-closed class="mx-auto mb-3 size-10 text-zinc-300" />
                            <p class="text-sm text-zinc-600">No permissions found.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 px-5 py-3 text-xs text-zinc-500 dark:border-zinc-700">
        <span>{{ $shown }} of {{ $stats['total'] }} permissions shown</span>
        <span>{{ $role !== '' ? 'Green: the '.$role.' role has it.' : 'The number is how many roles have it. Hover to see which.' }}</span>
    </div>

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
