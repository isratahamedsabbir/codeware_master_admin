{{--
    Company — the one-pager's content, shown under Page Settings → Home.

    Every section is its own collapse card, bound to the screen's `$settings`
    (scalars), `$repeaters` (lists) and `$uploads` (direct file uploads) bags.
    Read back through Themes\Company\Support\CompanyProfile; a section with no
    content is not drawn on the site. Services come from the Services screen and
    news from Posts, not from here.
--}}
@php
    $field = fn (string $key) => $settings[$key] ?? '';
@endphp
<div wire:key="company-home-content" class="space-y-3">

    {{-- ══ Hero ══ --}}
    <x-admin-collapse-section icon="home" title="Hero" description="The headline visitors see first." :locales="['en', 'bn']">
        <div class="grid grid-cols-1 items-start gap-6 p-5 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <x-admin-theme-upload upload-key="theme_company_hero_image" type="image" label="Hero image"
                hint="Optional. Without one the headline is centred."
                size-hint="4:3, roughly 1280 × 960"
                :value="$settings['theme_company_hero_image'] ?? ''" :pending="$uploads['theme_company_hero_image'] ?? null" />

            <div class="grid grid-cols-1 content-start gap-5 sm:grid-cols-2">
                <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5 sm:col-span-2 sm:grid-cols-2">
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">Small label<x-field-hint text="The pill above the headline, e.g. 'Software company in Dhaka'." /></flux:label>
                        <flux:input wire:model="settings.theme_company_hero_eyebrow" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">Headline<x-field-hint text="Blank uses the site name." /></flux:label>
                        <flux:input wire:model="settings.theme_company_hero_title" placeholder="We build software that grows your business" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">Sub-headline</flux:label>
                        <flux:textarea wire:model="settings.theme_company_hero_subtitle" class="h-24" />
                    </flux:field>
                    <flux:field><flux:label badge="en">Main button</flux:label><flux:input wire:model="settings.theme_company_hero_cta_label" placeholder="Get a quote" /></flux:field>
                    <flux:field><flux:label>Main button link</flux:label><flux:input wire:model="settings.theme_company_hero_cta_url" placeholder="#contact" /></flux:field>
                    <flux:field><flux:label badge="en">Second button</flux:label><flux:input wire:model="settings.theme_company_hero_cta2_label" placeholder="See our work" /></flux:field>
                    <flux:field><flux:label>Second button link</flux:label><flux:input wire:model="settings.theme_company_hero_cta2_url" placeholder="#work" /></flux:field>
                </x-admin-locale-panel>

                <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5 sm:col-span-2 sm:grid-cols-2">
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_company_hero_eyebrow_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Headline</flux:label><flux:input wire:model="settings.theme_company_hero_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Sub-headline</flux:label><flux:textarea wire:model="settings.theme_company_hero_subtitle_bn" class="h-24" /></flux:field>
                    <flux:field><flux:label badge="bn">Main button</flux:label><flux:input wire:model="settings.theme_company_hero_cta_label_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Second button</flux:label><flux:input wire:model="settings.theme_company_hero_cta2_label_bn" /></flux:field>
                </x-admin-locale-panel>
            </div>
        </div>
    </x-admin-collapse-section>

    {{-- ══ Numbers ══ --}}
    <x-admin-collapse-section icon="chart-bar" title="Key numbers" description="The row under the hero, e.g. 120+ projects.">
        <div class="p-5">
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_stats"
                empty-title="No numbers yet" empty-hint="The row stays hidden until you add one." add-label="Add number" :max="4" :columns="2"
                :fields="[
                    ['name' => 'value', 'label' => 'Number', 'placeholder' => '120+'],
                    ['name' => 'label', 'label' => 'Label', 'placeholder' => 'Projects delivered'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Clients ══ --}}
    <x-admin-collapse-section icon="building-office" title="Clients" description="Logos shown under the hero.">
        <div class="p-5">
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_clients"
                empty-title="No clients yet" empty-hint="The strip stays hidden until you add one." add-label="Add client" :max="12" :columns="2"
                :fields="[
                    ['name' => 'name', 'label' => 'Company name', 'placeholder' => 'Acme Ltd'],
                    ['name' => 'logo', 'label' => 'Logo', 'type' => 'media', 'pickerLabel' => 'Client logo', 'sizeHint' => 'Wide logo on transparent background'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ About ══ --}}
    <x-admin-collapse-section icon="information-circle" title="About us" description="Who you are, plus the points you want remembered." :locales="['en', 'bn']">
        <div class="grid grid-cols-1 items-start gap-6 p-5 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <x-admin-theme-upload upload-key="theme_company_about_image" type="image" label="About image"
                hint="Optional photo of the office or team." size-hint="5:4, roughly 1000 × 800"
                :value="$settings['theme_company_about_image'] ?? ''" :pending="$uploads['theme_company_about_image'] ?? null" />

            <div class="space-y-5">
                <x-admin-locale-panel code="en" class="space-y-5">
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_company_about_title" placeholder="A team that cares about your outcome" /></flux:field>
                    <flux:field><flux:label badge="en">Text</flux:label><flux:textarea wire:model="settings.theme_company_about_text" class="h-36" /></flux:field>
                </x-admin-locale-panel>
                <x-admin-locale-panel code="bn" class="space-y-5">
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_company_about_title_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Text</flux:label><flux:textarea wire:model="settings.theme_company_about_text_bn" class="h-36" /></flux:field>
                </x-admin-locale-panel>

                <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_highlights"
                    empty-title="No highlights yet" empty-hint="A short checklist beside the text." add-label="Add highlight" :max="6" :columns="1"
                    :fields="[
                        ['name' => 'title', 'label' => 'Highlight', 'placeholder' => '10+ years of experience'],
                        ['name' => 'description', 'label' => 'Detail (optional)', 'type' => 'textarea'],
                    ]" />
            </div>
        </div>
    </x-admin-collapse-section>

    {{-- ══ Work ══ --}}
    <x-admin-collapse-section icon="folder" title="Selected work" description="Projects and case studies.">
        <div class="p-5">
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_projects"
                empty-title="No projects yet" empty-hint="The section stays hidden until you add one." add-label="Add project" :max="12" :columns="2"
                :fields="[
                    ['name' => 'title', 'label' => 'Project name', 'wide' => true],
                    ['name' => 'category', 'label' => 'Category', 'placeholder' => 'Web app', 'wide' => true],
                    ['name' => 'image', 'label' => 'Image', 'type' => 'media', 'pickerLabel' => 'Project image', 'sizeHint' => '16:10, roughly 1280 × 800'],
                    ['name' => 'description', 'label' => 'Short description', 'type' => 'textarea'],
                    ['name' => 'link', 'label' => 'Link (optional)', 'placeholder' => 'https://example.com', 'wide' => true],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Process ══ --}}
    <x-admin-collapse-section icon="arrow-path" title="Our process" description="How a project goes from idea to launch.">
        <div class="p-5">
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_process"
                empty-title="No steps yet" empty-hint="The section stays hidden until you add one." add-label="Add step" :max="6" :columns="1"
                :fields="[
                    ['name' => 'title', 'label' => 'Step', 'placeholder' => 'Discovery'],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Team ══ --}}
    <x-admin-collapse-section icon="user-group" title="Team" description="The people behind the work.">
        <div class="p-5">
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_team"
                empty-title="No team members yet" empty-hint="The section stays hidden until you add one." add-label="Add member" :max="12" :columns="2"
                :fields="[
                    ['name' => 'name', 'label' => 'Name', 'wide' => true],
                    ['name' => 'role', 'label' => 'Role', 'placeholder' => 'CEO', 'wide' => true],
                    ['name' => 'photo', 'label' => 'Photo', 'type' => 'media', 'pickerLabel' => 'Team photo', 'sizeHint' => 'Square, roughly 400 × 400'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Testimonials ══ --}}
    <x-admin-collapse-section icon="chat-bubble-left-right" title="Testimonials" description="What clients say about you.">
        <div class="p-5">
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_testimonials"
                empty-title="No testimonials yet" empty-hint="The section stays hidden until you add one." add-label="Add testimonial" :max="9" :columns="2"
                :fields="[
                    ['name' => 'quote', 'label' => 'Quote', 'type' => 'textarea'],
                    ['name' => 'author', 'label' => 'Name', 'wide' => true],
                    ['name' => 'role', 'label' => 'Role, Company', 'wide' => true],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Call to action ══ --}}
    <x-admin-collapse-section icon="megaphone" title="Call to action" description="A coloured banner before the contact form. Blank title hides it." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <flux:field class="sm:col-span-2"><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_company_cta_title" placeholder="Ready to start your project?" /></flux:field>
                <flux:field class="sm:col-span-2"><flux:label badge="en">Text</flux:label><flux:textarea wire:model="settings.theme_company_cta_text" class="h-20" /></flux:field>
                <flux:field><flux:label badge="en">Button</flux:label><flux:input wire:model="settings.theme_company_cta_label" placeholder="Talk to us" /></flux:field>
                <flux:field><flux:label>Button link</flux:label><flux:input wire:model="settings.theme_company_cta_url" placeholder="#contact" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <flux:field class="sm:col-span-2"><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_company_cta_title_bn" /></flux:field>
                <flux:field class="sm:col-span-2"><flux:label badge="bn">Text</flux:label><flux:textarea wire:model="settings.theme_company_cta_text_bn" class="h-20" /></flux:field>
                <flux:field><flux:label badge="bn">Button</flux:label><flux:input wire:model="settings.theme_company_cta_label_bn" /></flux:field>
            </x-admin-locale-panel>
        </div>
    </x-admin-collapse-section>
</div>
