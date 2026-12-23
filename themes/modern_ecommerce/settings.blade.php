{{--
    Modern Ecommerce theme settings. The wire:key is load-bearing: theme settings
    partials are swapped into one slot, and an unkeyed root keeps the first x-data.
--}}
<div wire:key="theme-settings-{{ $themeSlug }}" class="grid grid-cols-1 gap-5">
    <flux:field>
        <flux:label>Accent color<x-field-hint text="Buttons, prices, badges and links. Leave empty for the default red." /></flux:label>
        <flux:input type="color" wire:model="settings.theme_modern_ecommerce_accent_color" />
    </flux:field>

    <x-admin-font-picker
        model="settings.theme_modern_ecommerce_font"
        :value="$settings['theme_modern_ecommerce_font'] ?? ''"
        own-face="plus-jakarta"
        own-label="Plus Jakarta Sans"
        hint="Applies to this theme's public pages only."
        description="Theme default keeps Plus Jakarta Sans. Anything else replaces it for this theme alone." />

    {{-- Storefront text: the headings and labels the home page prints. Normally edited on the
         page itself (Edit on site); blank means the built-in wording. --}}
    <div class="grid gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="sm">Storefront text</flux:heading>
            <flux:field>
                <flux:label>Home — "Shop by category" heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_shop_by_category_title" placeholder="Shop by category" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_shop_by_category_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Home — "New arrival" heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_new_arrival_title" placeholder="New arrival" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_new_arrival_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Home — "Best selling" heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_best_selling_title" placeholder="Best selling" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_best_selling_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Home — "Featured products" heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_featured_title" placeholder="Featured products" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_featured_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Home — "Digital products" heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_digital_title" placeholder="Digital products" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_digital_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Home — "Brands" heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_brands_title" placeholder="Brands" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_brands_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Footer — quick links heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_links_title" placeholder="Customer care" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_links_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Footer — social heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_connect_title" placeholder="Connect" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_connect_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Footer — newsletter heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_newsletter_title" placeholder="Newsletter" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_newsletter_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Footer — note under the newsletter heading</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_note" placeholder="Join our exclusive club for priority access to new collections…" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_footer_note_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>"View all" link label</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_view_all_label" placeholder="View all" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_view_all_label_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 1 — title</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_1_title" placeholder="Free shipping" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_1_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 1 — text</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_1_text" placeholder="On orders over the minimum" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_1_text_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 2 — title</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_2_title" placeholder="Easy returns" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_2_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 2 — text</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_2_text" placeholder="7-day exchange policy" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_2_text_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 3 — title</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_3_title" placeholder="Secure payment" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_3_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 3 — text</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_3_text" placeholder="Protected checkout" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_3_text_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 4 — title</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_4_title" placeholder="Support" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_4_title_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
            <flux:field>
                <flux:label>Trust strip 4 — text</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_4_text" placeholder="Here to help, every day" />
                    <flux:input wire:model="settings.theme_modern_ecommerce_trust_4_text_bn" placeholder="বাংলা" />
                </div>
            </flux:field>
    </div>
</div>

@fluxScripts
