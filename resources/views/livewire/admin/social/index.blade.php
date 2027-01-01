<div class="max-w-[1600px] space-y-6">
    @php
        $known = \App\Support\SocialPlatforms::ALL;
        $used = array_column($links, 'platform');
    @endphp

    <x-admin-section-card icon="share" title="Social Links"
        description="Where each platform icon should link to. Leave a link blank to hide that platform on the site.">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-start">
            @foreach ($links as $index => $link)
                @php
                    $isNew = $link['id'] === null;
                    $brand = $known[$link['platform']] ?? null;
                    $isWhatsapp = $link['platform'] === 'whatsapp';
                @endphp
                <div wire:key="social-{{ $link['id'] ?? $link['key'] ?? 'new-'.$index }}"
                    class="@if ($isNew) border-dashed @endif rounded-lg border border-zinc-300 overflow-hidden">
                    <div class="flex items-center justify-between gap-2 px-3 py-2.5 bg-zinc-50 border-b border-zinc-300">
                        <div class="min-w-0 flex-1">
                            @if ($isNew)
                                <input type="text" wire:model="links.{{ $index }}.platform" list="social-platforms" maxlength="50"
                                    placeholder="{{ __('Platform (e.g. Discord)') }}" aria-label="{{ __('Platform') }}"
                                    class="w-full border-0 bg-transparent px-0 py-0 text-sm font-medium text-zinc-700 placeholder:text-zinc-400 focus:outline-none focus:ring-0" />
                            @else
                                <div class="flex items-center gap-2 text-sm text-zinc-500">
                                    <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-[10px] font-bold text-white"
                                        style="background-color: {{ $brand['color'] ?? '#71717a' }}" aria-hidden="true">
                                        @if ($brand)
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor">{!! $brand['icon'] !!}</svg>
                                        @else
                                            {{ mb_strtoupper(mb_substr($link['label'], 0, 1)) }}
                                        @endif
                                    </span>
                                    <span class="truncate font-medium text-zinc-700">{{ $link['label'] }}</span>
                                </div>
                            @endif
                        </div>
                        <button type="button" wire:click="removeLink({{ $index }})"
                            @unless ($isNew) wire:confirm="{{ __('Remove this link from the site?') }}" @endunless
                            title="{{ __('Remove this link') }}" aria-label="{{ __('Remove this link') }}"
                            class="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-zinc-400 transition hover:bg-red-50 hover:text-red-600 cursor-pointer">
                            <flux:icon.trash class="size-3.5" />
                        </button>
                    </div>

                    <div class="px-3 py-3">
                        <div class="flex items-center gap-2">
                            <div class="flex min-w-0 flex-1 items-center rounded-md border border-zinc-300 overflow-hidden focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                                <span class="shrink-0 px-2.5 bg-zinc-50 border-r border-zinc-300 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">
                                    {{ $isWhatsapp ? __('Number') : 'URL' }}
                                </span>
                                <input type="text" wire:model="links.{{ $index }}.url" maxlength="255"
                                    wire:keydown.enter="saveLink({{ $index }})"
                                    inputmode="{{ $isWhatsapp ? 'tel' : 'url' }}"
                                    aria-label="{{ trim($link['label'].' '.($isWhatsapp ? __('Number') : 'URL')) }}"
                                    placeholder="{{ \App\Support\SocialPlatforms::placeholder($link['platform']) }}"
                                    class="flex-1 min-w-0 border-0 px-2.5 py-1.5 text-sm text-zinc-700 placeholder:text-zinc-400 focus:outline-none focus:ring-0" />
                            </div>

                            <flux:button variant="primary" size="sm" wire:click="saveLink({{ $index }})"
                                wire:loading.attr="disabled" wire:target="saveLink({{ $index }})">{{ __('Save') }}</flux:button>
                        </div>

                        @foreach (['platform', 'url'] as $field)
                            @error("links.{$index}.{$field}")
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <datalist id="social-platforms">
            @foreach (array_diff_key($known, array_flip($used)) as $platform)
                <option value="{{ $platform['label'] }}"></option>
            @endforeach
        </datalist>

        <div class="mt-5">
            <flux:button size="sm" variant="outline" icon="plus" wire:click="addLink">{{ __('Add social link') }}</flux:button>
        </div>
    </x-admin-section-card>
</div>
