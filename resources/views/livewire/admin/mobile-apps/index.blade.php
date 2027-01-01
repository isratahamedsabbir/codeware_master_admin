<div class="max-w-[1600px] space-y-6">
    <x-admin-section-card icon="device-phone-mobile" title="Mobile App Downloads"
        description="The app download badges in the footer of the ecommerce themes. Leave a link blank to hide its badge.">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 items-start">
            @foreach ($stores as $platform => $store)
                @php
                    $live = $saved->get($platform);
                @endphp
                <div wire:key="store-{{ $platform }}" class="rounded-lg border border-zinc-300 overflow-hidden">
                    <div class="flex items-center justify-between gap-2 px-3 py-2.5 bg-zinc-50 border-b border-zinc-300">
                        <div class="flex min-w-0 items-center gap-2 text-sm">
                            <svg class="size-5 shrink-0 text-zinc-800 dark:text-zinc-100" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $store['icon'] !!}</svg>
                            <span class="truncate font-medium text-zinc-700">{{ $store['name'] }}</span>
                            <span class="text-xs text-zinc-400">{{ $store['device'] }}</span>
                        </div>
                        <flux:badge size="sm" color="{{ $live ? 'green' : 'zinc' }}">{{ $live ? __('Visible') : __('Hidden') }}</flux:badge>
                    </div>

                    <div class="space-y-3 px-3 py-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <div class="flex min-w-0 flex-1 items-center rounded-md border border-zinc-300 overflow-hidden focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                                    <span class="shrink-0 px-2.5 bg-zinc-50 border-r border-zinc-300 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">URL</span>
                                    <input type="text" inputmode="url" maxlength="2048" wire:model="urls.{{ $platform }}"
                                        wire:keydown.enter="save('{{ $platform }}')"
                                        aria-label="{{ $store['name'] }} URL" placeholder="{{ $store['placeholder'] }}"
                                        class="flex-1 min-w-0 border-0 px-2.5 py-1.5 text-sm text-zinc-700 placeholder:text-zinc-400 focus:outline-none focus:ring-0" />
                                </div>
                                <flux:button variant="primary" size="sm" wire:click="save('{{ $platform }}')"
                                    wire:loading.attr="disabled" wire:target="save('{{ $platform }}')">{{ __('Save') }}</flux:button>
                            </div>
                            @error("urls.{$platform}")
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- The badge as the footer shows it; on a saved link it opens the store, to check it. --}}
                        <div class="flex flex-wrap items-center gap-3">
                            <a @if ($live) href="{{ $live }}" target="_blank" rel="noopener noreferrer" title="{{ __('Open the saved link') }}" @endif
                                class="inline-flex h-11 items-center gap-2 rounded-md px-3 text-white"
                                style="background-color: #111{{ $live ? '' : '; opacity: .4' }}">
                                <svg class="size-6 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $store['icon'] !!}</svg>
                                <span class="leading-none">
                                    <span class="block" style="font-size: 9px">{{ __($store['tagline']) }}</span>
                                    <span class="mt-0.5 block text-sm font-semibold">{{ $store['name'] }}</span>
                                </span>
                            </a>
                            <span class="text-xs text-zinc-500">{{ $live ? __('Click the badge to test the saved link.') : __('No link saved, so visitors do not see this badge.') }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-admin-section-card>
</div>
