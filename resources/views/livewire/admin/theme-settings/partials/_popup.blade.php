{{--
    Theme Settings → Popup. Every field saves itself (Index::savePopup()), so the
    status line and the preview, both drawn from the saved values, follow each change.
--}}
@php
    use App\Support\Popup;

    $statusColor = [
        'live' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
        'off' => 'border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
        'scheduled' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300',
        'ended' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
        'blocked' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    ][$popupStatus['state']];
    $heading = 'text-sm font-semibold text-zinc-800 dark:text-zinc-100';
@endphp

<x-admin-section-card plain header-border="border-zinc-100" class="overflow-visible!" icon="megaphone" title="Popup"
    description="One popup for the whole site, in every theme. Each change is saved as you make it."
    :collapsible="false">

    <x-slot:actions>
        <flux:switch wire:model.live="settings.popup_enabled" aria-label="Show Announcement Popup" title="Show Announcement Popup" />
    </x-slot:actions>

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-8">

            {{-- What it is for --}}
            <section class="space-y-4">
                <h3 class="{{ $heading }}">What is it for?</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3" role="radiogroup" aria-label="What is it for?">
                    @foreach ([
                        'announcement' => ['megaphone', 'News, a notice or a link'],
                        'coupon' => ['ticket', 'Hands out one of your coupons'],
                        'newsletter' => ['envelope', 'Collects emails into Subscribers'],
                    ] as $type => [$icon, $hint])
                        <button type="button" role="radio" wire:click="$set('settings.popup_type', '{{ $type }}')"
                            aria-checked="{{ $settings['popup_type'] === $type ? 'true' : 'false' }}"
                            @class([
                                'flex items-start gap-3 rounded-lg border p-3 text-start transition sm:flex-col sm:gap-2',
                                'border-primary bg-primary/5 ring-1 ring-primary' => $settings['popup_type'] === $type,
                                'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700 dark:hover:border-zinc-600' => $settings['popup_type'] !== $type,
                            ])>
                            <x-dynamic-component :component="'flux::icon.'.$icon" class="mt-0.5 size-5 shrink-0 text-primary" />
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ Popup::OPTIONS['popup_type'][$type] }}</span>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>

                @if ($settings['popup_type'] !== 'announcement')
                    <flux:field wire:key="popup-coupon-field">
                        <flux:label>{{ $settings['popup_type'] === 'coupon' ? 'Coupon' : 'Thank-you coupon (optional)' }}</flux:label>
                        <flux:select wire:model.live="settings.popup_coupon">
                            <flux:select.option value="">{{ $settings['popup_type'] === 'coupon' ? 'Choose a coupon' : 'No coupon' }}</flux:select.option>
                            @foreach ($popupCoupons as $coupon)
                                <flux:select.option value="{{ $coupon->code }}">{{ $coupon->code }}, {{ Popup::couponLabel($coupon) }}{{ $coupon->isExpired() ? ' (expired)' : ($coupon->isExhausted() ? ' (used up)' : '') }}</flux:select.option>
                            @endforeach
                            @if ($settings['popup_coupon'] !== '' && ! $popupCoupons->contains('code', $settings['popup_coupon']))
                                <flux:select.option value="{{ $settings['popup_coupon'] }}">{{ $settings['popup_coupon'] }} (not active)</flux:select.option>
                            @endif
                        </flux:select>
                        <flux:description>
                            {{ $settings['popup_type'] === 'coupon' ? 'The discount and minimum order are filled in from the coupon.' : 'The code appears only after somebody signs up.' }}
                            The popup stops by itself when the coupon expires or runs out.
                        </flux:description>
                        <flux:error name="settings.popup_coupon" />
                    </flux:field>
                @endif
            </section>

            {{-- Text --}}
            <section class="space-y-4">
                <h3 class="{{ $heading }}">Text and button</h3>
                <x-admin-locale-tabs>
                    @foreach (\App\Support\Locale::translatable() as $language)
                        @php
                            $name = fn (string $key) => 'settings.'.Popup::localKey($key, $language->code);
                            $primary = $language->code === \App\Support\Locale::primary();
                        @endphp
                        <x-admin-locale-panel :code="$language->code" class="space-y-4" wire:key="popup-text-{{ $language->code }}">
                            <flux:field>
                                <flux:label>Title</flux:label>
                                <flux:input wire:model.live.blur="{{ $name('popup_title') }}" maxlength="150" placeholder="{{ $primary ? 'e.g. Welcome to our store' : $settings['popup_title'] }}" />
                                <flux:error name="{{ $name('popup_title') }}" />
                            </flux:field>
                            <flux:field>
                                <flux:label>Description</flux:label>
                                <flux:textarea wire:model.live.blur="{{ $name('popup_description') }}" rows="3" maxlength="600" placeholder="{{ $primary ? 'One or two short sentences' : $settings['popup_description'] }}" />
                                <flux:error name="{{ $name('popup_description') }}" />
                            </flux:field>
                            <flux:field>
                                <flux:label>Button label</flux:label>
                                <flux:input wire:model.live.blur="{{ $name('popup_button_label') }}" maxlength="150" placeholder="{{ $primary ? 'Leave empty for no button' : $settings['popup_button_label'] }}" />
                                <flux:error name="{{ $name('popup_button_label') }}" />
                            </flux:field>
                        </x-admin-locale-panel>
                    @endforeach
                </x-admin-locale-tabs>

                <flux:field>
                    <flux:label>Button link</flux:label>
                    <flux:input wire:model.live.blur="settings.popup_button_url" placeholder="/blog or https://..." />
                    @if ($popupLinkBroken)
                        <p class="flex items-start gap-1.5 text-xs font-medium text-amber-700 dark:text-amber-400">
                            <flux:icon.exclamation-triangle class="size-4 shrink-0" />
                            The current theme has no page at this address, so the button is hidden. Enter another link.
                        </p>
                    @endif
                    <flux:error name="settings.popup_button_url" />
                </flux:field>
            </section>

            {{-- Design --}}
            <section class="space-y-4">
                <h3 class="{{ $heading }}">Design</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Shape</flux:label>
                        <flux:select wire:model.live="settings.popup_layout">
                            @foreach (Popup::OPTIONS['popup_layout'] as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
                        </flux:select>
                    </flux:field>
                    <flux:field x-data="{ get color() { return $wire.settings.popup_color || '' } }">
                        <flux:label>Button colour</flux:label>
                        <div class="flex items-center gap-2">
                            <label class="relative size-10 shrink-0 cursor-pointer overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700" :style="/^#[0-9a-f]{6}$/i.test(color) && { backgroundColor: color }">
                                <input type="color" class="absolute inset-0 size-full cursor-pointer opacity-0" :value="color || '#1e7bc4'"
                                    x-on:change="$wire.set('settings.popup_color', $event.target.value)" aria-label="Pick button colour" />
                            </label>
                            <flux:input wire:model.live.blur="settings.popup_color" placeholder="Theme colour" class="flex-1" />
                            <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" x-show="color" x-cloak x-on:click="$wire.set('settings.popup_color', '')" aria-label="Back to the theme colour" />
                        </div>
                        <flux:error name="settings.popup_color" />
                    </flux:field>
                </div>

                <div x-show="$wire.settings.popup_layout !== 'bar'" class="space-y-4">
                    <x-media-picker model="settings.popup_image" label="Image" size-hint="Recommended 800 × 600" preview dropzone drop-height="h-36"
                        only-images mimes="jpg,jpeg,png,gif,webp,avif" :max-size-mb="4" placeholder="Choose from the library" />
                    <flux:field x-show="$wire.settings.popup_image" x-cloak>
                        <flux:label>Image position</flux:label>
                        <flux:select wire:model.live="settings.popup_image_style">
                            @foreach (Popup::OPTIONS['popup_image_style'] as $value => $label)
                                @continue($value === 'side' && $settings['popup_layout'] === 'corner' && $settings['popup_image_style'] !== 'side')
                                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </flux:field>
                </div>
            </section>

            {{-- When --}}
            <section class="space-y-4">
                <h3 class="{{ $heading }}">When to show it</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Open it</flux:label>
                        <flux:select wire:model.live="settings.popup_trigger">
                            @foreach (Popup::OPTIONS['popup_trigger'] as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
                        </flux:select>
                        <flux:description x-show="$wire.settings.popup_trigger === 'exit'" x-cloak>When the mouse leaves the top of the page. Phones have no mouse, so there it opens after 30 seconds.</flux:description>
                    </flux:field>
                    <flux:field x-show="$wire.settings.popup_trigger === 'delay'">
                        <flux:label>Seconds to wait</flux:label>
                        <flux:input type="number" min="0" max="300" wire:model.live.blur="settings.popup_delay" />
                        <flux:error name="settings.popup_delay" />
                    </flux:field>
                    <flux:field x-show="$wire.settings.popup_trigger === 'scroll'" x-cloak>
                        <flux:label>How far down the page (%)</flux:label>
                        <flux:input type="number" min="1" max="100" wire:model.live.blur="settings.popup_scroll" />
                        <flux:error name="settings.popup_scroll" />
                    </flux:field>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Once closed, show it again</flux:label>
                        <flux:select wire:model.live="settings.popup_frequency">
                            @foreach (Popup::OPTIONS['popup_frequency'] as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
                        </flux:select>
                    </flux:field>
                    <flux:field x-show="$wire.settings.popup_frequency === 'days'" x-cloak>
                        <flux:label>Days to wait</flux:label>
                        <flux:input type="number" min="1" max="365" wire:model.live.blur="settings.popup_frequency_days" />
                        <flux:error name="settings.popup_frequency_days" />
                    </flux:field>
                </div>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Anyone who uses the button or signs up is not shown it again. If you change the offer, everyone sees the new one.</p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Start (optional)</flux:label>
                        <flux:input type="datetime-local" wire:model.live.blur="settings.popup_starts_at" />
                        <flux:error name="settings.popup_starts_at" />
                    </flux:field>
                    <flux:field>
                        <flux:label>End (optional)</flux:label>
                        <flux:input type="datetime-local" wire:model.live.blur="settings.popup_ends_at" />
                        <flux:error name="settings.popup_ends_at" />
                    </flux:field>
                </div>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Times are in {{ display_timezone() }} (Settings → General).</p>

                <flux:field variant="inline">
                    <flux:switch wire:model.live="settings.popup_countdown" />
                    <flux:label>Show a countdown to the end</flux:label>
                </flux:field>
                @if ($settings['popup_countdown'] && ! $popupCard['countdownTo'])
                    <p class="text-xs font-medium text-amber-700 dark:text-amber-400">There is nothing to count down to yet. Set an end time{{ $settings['popup_type'] === 'announcement' ? '' : ', or use a coupon that expires' }}.</p>
                @endif
            </section>

            {{-- Where and who --}}
            <section class="space-y-4">
                <h3 class="{{ $heading }}">Where and to whom</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    @foreach (['popup_pages' => 'Pages', 'popup_audience' => 'Visitors', 'popup_device' => 'Devices'] as $key => $label)
                        <flux:field>
                            <flux:label>{{ $label }}</flux:label>
                            <flux:select wire:model.live="settings.{{ $key }}">
                                @foreach (Popup::OPTIONS[$key] as $value => $option) <flux:select.option value="{{ $value }}">{{ $option }}</flux:select.option> @endforeach
                            </flux:select>
                        </flux:field>
                    @endforeach
                </div>
                <flux:field x-show="['only', 'except'].includes($wire.settings.popup_pages)" x-cloak>
                    <flux:label>Page addresses, one per line</flux:label>
                    <flux:textarea wire:model.live.blur="settings.popup_page_paths" rows="3" placeholder="/blog&#10;/products/*" />
                    <flux:description>Use * for everything under an address. / is the home page.</flux:description>
                    <flux:error name="settings.popup_page_paths" />
                </flux:field>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Checkout, sign-in and product landing pages never show it.</p>
            </section>
        </div>

        {{-- Status + preview --}}
        <div class="min-w-0">
            <div class="space-y-4 xl:sticky xl:top-20">
                <p class="rounded-lg border px-3.5 py-2.5 text-sm font-medium {{ $statusColor }}" role="status" data-popup-status="{{ $popupStatus['state'] }}">{{ $popupStatus['message'] }}</p>

                {{-- The transform makes this box, not the window, what the popup is fixed to. --}}
                <div class="relative h-[32rem] overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900" style="transform: translateZ(0)" aria-label="Preview">
                    <div class="space-y-3 p-6" aria-hidden="true">
                        <div class="h-4 w-1/3 rounded bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-2/3 rounded bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-1/2 rounded bg-zinc-200 dark:bg-zinc-800"></div>
                    </div>
                    @include('frontend.partials._popup-card', ['card' => $popupCard, 'preview' => true])
                </div>

                @if ($popupStatus['state'] === 'live')
                    <flux:button size="sm" variant="outline" icon="arrow-top-right-on-square" :href="$popupPreviewUrl" target="_blank">Try it on the site</flux:button>
                @endif
            </div>
        </div>
    </div>
</x-admin-section-card>
