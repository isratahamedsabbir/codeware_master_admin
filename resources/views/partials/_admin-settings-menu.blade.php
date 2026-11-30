{{-- The "Settings" chooser of a module's list screen: one row per settings modal,
     picking a row closes this chooser and opens that modal. Needs $title and
     $items — [[modal name, flux icon, title, hint], ...]. Gated as a whole so the
     markup never reaches a staff response. --}}
@can('access-admin-system')
    <flux:modal name="module-settings-menu" class="md:w-96"
        x-on:open-modal.window="if ($event.detail.name === 'module-settings-menu') $flux.modal('module-settings-menu').show()"
        x-on:close-modal.window="if ($event.detail.name === 'module-settings-menu') $flux.modal('module-settings-menu').close()">
        <div class="space-y-4">
            <flux:heading>{{ __($title) }}</flux:heading>

            <div class="divide-y divide-zinc-100 rounded-lg border border-zinc-100">
                @foreach ($items as [$target, $icon, $itemTitle, $hint])
                    <button type="button"
                        x-on:click="$dispatch('close-modal', { name: 'module-settings-menu' }); $nextTick(() => $dispatch('open-modal', { name: '{{ $target }}' }))"
                        class="flex w-full items-center gap-3 px-3 py-3 text-left transition-colors hover:bg-indigo-50/50 cursor-pointer">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                            <x-dynamic-component :component="'flux::icon.'.$icon" class="size-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium text-zinc-800">{{ __($itemTitle) }}</span>
                            <span class="block text-xs text-zinc-400">{{ __($hint) }}</span>
                        </span>
                        <flux:icon.chevron-right class="size-4 text-zinc-300" />
                    </button>
                @endforeach
            </div>
        </div>
    </flux:modal>
@endcan
