{{-- "Show in Pages" modal of a module's list screen. Needs $types (keys of
     PagesListing::TYPES) and a component using ManagesPagesListing. --}}
@can('access-admin-system')
    <flux:modal name="pages-listing-settings" class="md:w-[28rem]"
        x-on:open-modal.window="if ($event.detail.name === 'pages-listing-settings') $flux.modal('pages-listing-settings').show()"
        x-on:close-modal.window="if ($event.detail.name === 'pages-listing-settings') $flux.modal('pages-listing-settings').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                    <flux:icon.document-text class="w-5 h-5 text-primary" />
                </div>
                <flux:heading>{{ __('Show in Pages list') }}</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">
                {{ __('Every record here has its own page. Choose whether those pages are listed on the Pages screen.') }}
            </flux:text>

            @foreach ($types as $pagesType)
                <flux:field>
                    <flux:label>{{ \App\Support\PagesListing::TYPES[$pagesType] }} {{ __('pages') }}</flux:label>
                    <select wire:model="pagesListing.{{ $pagesType }}"
                        class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700">
                        <option value="1">{{ __('Yes — show in Pages') }}</option>
                        <option value="0">{{ __('No — hide from Pages') }}</option>
                    </select>
                </flux:field>
            @endforeach

            <div class="flex gap-2 pt-1">
                <flux:button size="sm" variant="primary" wire:click="savePagesListing" wire:loading.attr="disabled">{{ __('Save') }}</flux:button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
@endcan
