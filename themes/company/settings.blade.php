{{--
    Company theme settings — the global look: the accent colour (logo badge, avatars,
    buttons). Bound to the Theme Settings screen via wire:model="settings.*".
    The wire:key is load-bearing: theme settings partials are swapped into one slot.
--}}
@php
    $companyPresets = [['#2563eb', 'Blue'], ['#dc2626', 'Red'], ['#059669', 'Green'], ['#7c3aed', 'Violet'], ['#ea580c', 'Orange'], ['#18181b', 'Ink']];
@endphp
<div wire:key="theme-settings-{{ $themeSlug }}"
    x-data="{ get accent() { const v = ($wire.settings.theme_company_accent_color || '').trim(); return /^#[0-9a-fA-F]{3,8}$/.test(v) ? v : '#2563eb'; } }"
    class="min-w-0 space-y-6">
    <section class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <header class="flex items-center gap-3 border-b border-zinc-100 px-5 py-3.5 dark:border-zinc-800">
            <span class="flex size-8 items-center justify-center rounded-lg bg-zinc-100 text-zinc-500 dark:bg-zinc-800"><flux:icon.swatch class="size-4" /></span>
            <div>
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Accent colour</h3>
                <p class="text-xs text-zinc-500">The logo badge, channel avatars and buttons. Videos themselves come from Posts → Video.</p>
            </div>
        </header>
        <div class="space-y-5 p-5">
            <div class="flex flex-wrap gap-2.5">
                @foreach ($companyPresets as [$hex, $name])
                    <button type="button" title="{{ $name }} · {{ $hex }}" aria-label="{{ $name }}"
                        x-on:click="$wire.set('settings.theme_company_accent_color', '{{ $hex }}')"
                        :class="accent.toLowerCase() === '{{ $hex }}' ? 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-900' : 'ring-1 ring-zinc-200 hover:ring-zinc-400 dark:ring-zinc-700'"
                        class="size-9 transition" style="background: {{ $hex }}; border-radius: 9999px"></button>
                @endforeach
            </div>
            <flux:field>
                <flux:label>Custom colour<x-field-hint text="Any hex value. Leave empty for the default blue." /></flux:label>
                <div class="w-40">
                    <flux:input wire:model.live.debounce.300ms="settings.theme_company_accent_color" placeholder="#2563eb" maxlength="9" class="font-mono uppercase" />
                </div>
            </flux:field>
        </div>
    </section>
    <section class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <x-admin-font-picker
            model="settings.theme_company_font"
            :value="$settings['theme_company_font'] ?? ''"
            hint="Applies to this theme's public pages only."
            description="Theme default keeps the font this theme ships with. Anything else replaces it for this theme alone." />
    </section>
</div>
