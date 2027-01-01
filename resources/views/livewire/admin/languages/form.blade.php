<div class="max-w-[1600px] w-full mx-auto flex-1">

    @push('page-header-actions')
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route('admin.languages') }}" wire:navigate>{{ __('Back') }}</flux:button>
    @endpush

    <div class="flex gap-5 items-start max-lg:flex-col max-lg:items-stretch">

        {{-- ── MAIN ── --}}
        <x-admin-section-card variant="postbox" :title="__('Language details')" :collapsible="false" class="flex-1 min-w-0 max-lg:w-full">

            @unless ($languageId)
                <div class="rounded-lg border border-primary/20 bg-primary/5 p-4">
                    <flux:field>
                        <flux:label>{{ __('Pick a language') }}</flux:label>
                        <flux:select wire:model.live="preset">
                            <flux:select.option value="">{{ __('Another language: I will fill it in') }}</flux:select.option>
                            @foreach ($presets as $presetCode => [$presetName, $presetNative])
                                <flux:select.option value="{{ $presetCode }}">{{ $presetName }} ({{ $presetNative }})</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:description>{{ __('Everything below is filled in for you.') }}</flux:description>
                    </flux:field>
                </div>
            @endunless

            <flux:field>
                <flux:label>{{ __('Name') }} <span class="text-red-500 ml-0.5">*</span></flux:label>
                <flux:input wire:model="name" placeholder="{{ __('e.g. Arabic') }}" />
                <flux:description>{{ __('The English name of the language, shown in this admin panel.') }}</flux:description>
                <flux:error name="name" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Native name') }}</flux:label>
                <flux:input wire:model="native_name" placeholder="{{ __('e.g. العربية') }}" />
                <flux:description>{{ __('How speakers write the language themselves. Used in the language switcher.') }}</flux:description>
                <flux:error name="native_name" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Locale code') }} <span class="text-red-500 ml-0.5">*</span></flux:label>
                <flux:input wire:model="code" placeholder="{{ __('e.g. ar or pt-br') }}"
                    :disabled="(bool) $languageId" class="font-mono" />
                <flux:description>
                    @if ($languageId)
                        {{ __('The code cannot be changed — existing translations are stored against it.') }}
                    @else
                        {{ __('An ISO code, optionally with a region: en, bn, ar, pt-br.') }}
                    @endif
                </flux:description>
                <flux:error name="code" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Flag') }}</flux:label>
                <flux:input wire:model="flag" placeholder="🇧🇩" class="max-w-24 text-lg" />
                <flux:description>{{ __('Optional emoji shown next to the language name.') }}</flux:description>
                <flux:error name="flag" />
            </flux:field>

            {{-- Footer --}}
            <div class="-mx-3 -mb-3 mt-4 flex items-center gap-3 flex-wrap rounded-b-[3px] border-t border-zinc-200 bg-zinc-50 px-3 py-3 dark:border-zinc-700 dark:bg-zinc-800/40">
                <x-admin-save-button :label="$languageId ? __('Update Language') : __('Create Language')" />
            </div>

        </x-admin-section-card>

        {{-- ── SIDEBAR ── --}}
        <div class="w-[320px] max-lg:w-full shrink-0 space-y-5">

            <x-admin-section-card variant="postbox" persist-key="language-settings" :title="__('Settings')" :collapsed="false"
                body-class="p-3 space-y-4" :description="__('Text direction and ordering in the switcher.')">

                <flux:field>
                    <flux:label>{{ __('Text direction') }}</flux:label>
                    <flux:select wire:model="direction">
                        <flux:select.option value="ltr">{{ __('Left to right (LTR)') }}</flux:select.option>
                        <flux:select.option value="rtl">{{ __('Right to left (RTL)') }}</flux:select.option>
                    </flux:select>
                    <flux:error name="direction" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Sort order') }}</flux:label>
                    <flux:input type="number" wire:model="sort_order" min="0" />
                    <flux:description>{{ __('Lower numbers appear first in the switcher.') }}</flux:description>
                    <flux:error name="sort_order" />
                </flux:field>

                <flux:field variant="inline">
                    <flux:switch wire:model="is_active" />
                    <flux:label>{{ __('Active') }}</flux:label>
                    <flux:description>{{ __('Inactive languages are hidden from the switcher.') }}</flux:description>
                </flux:field>

            </x-admin-section-card>

            @unless ($languageId)
                <div class="rounded-lg border border-primary/20 bg-primary/5 px-4 py-3">
                    <p class="text-xs text-zinc-700 leading-relaxed">
                        {{ __('After saving, press Translate on the language’s card to write its texts. Until then visitors see those texts in the original language.') }}
                    </p>
                </div>
            @endunless

        </div>

    </div>
</div>
