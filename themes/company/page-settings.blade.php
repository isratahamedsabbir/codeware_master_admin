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
            <div class="w-full max-w-60">
            <x-admin-theme-upload upload-key="theme_company_hero_image" type="image" label="Hero image"
                hint="Optional wide picture under the headline."
                size-hint="2:1, roughly 1600 × 800"
                :value="$settings['theme_company_hero_image'] ?? ''" :pending="$uploads['theme_company_hero_image'] ?? null" />
            </div>

            <div class="grid grid-cols-1 content-start gap-5 sm:grid-cols-2">
                <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5 sm:col-span-2 sm:grid-cols-2">
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">Small label<x-field-hint text="The pill above the headline, e.g. 'Software company in Dhaka'." /></flux:label>
                        <flux:input wire:model="settings.theme_company_hero_eyebrow" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">Headline<x-field-hint text="Blank uses the site name. Write *words* to colour them and [word] to put one in a highlight box." /></flux:label>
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

    {{-- ══ Technology logos ══ --}}
    <x-admin-collapse-section icon="cpu-chip" title="Technology logos" description="Small round logos circling under the headline.">
        <div class="space-y-5 p-5">
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_tech"
                empty-title="No logos yet" empty-hint="The section stays hidden until you add one." add-label="Add logo" :max="14" :columns="2"
                :fields="[
                    ['name' => 'name', 'label' => 'Technology', 'placeholder' => 'Laravel'],
                    ['name' => 'icon', 'label' => 'Logo', 'type' => 'media', 'pickerLabel' => 'Logo', 'sizeHint' => 'Square SVG or PNG on a transparent background'],
                ]" />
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
    <x-admin-collapse-section icon="building-office" title="Clients" description="Client logos. Eight or more slide in two rows." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en"><flux:field><flux:label badge="en">Section title</flux:label><flux:input wire:model="settings.theme_company_clients_title" placeholder="Trusted by" /></flux:field></x-admin-locale-panel>
            <x-admin-locale-panel code="bn"><flux:field><flux:label badge="bn">Section title</flux:label><flux:input wire:model="settings.theme_company_clients_title_bn" /></flux:field></x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_clients"
                empty-title="No clients yet" empty-hint="The section stays hidden until you add one." add-label="Add client" :max="40" :columns="2"
                :fields="[
                    ['name' => 'name', 'label' => 'Company name', 'placeholder' => 'Acme Ltd', 'wide' => true],
                    ['name' => 'logo', 'label' => 'Logo', 'type' => 'media', 'pickerLabel' => 'Logo', 'sizeHint' => 'Wide logo on a transparent background'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ About ══ --}}
    <x-admin-collapse-section icon="information-circle" title="About us" description="Who you are. Blank title and text hide the section." :locales="['en', 'bn']">
        <div class="grid grid-cols-1 items-start gap-6 p-5 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <div class="w-full max-w-60">
            <x-admin-theme-upload upload-key="theme_company_about_image" type="image" label="About image"
                hint="Optional photo of the office or team." size-hint="5:4, roughly 1000 × 800"
                :value="$settings['theme_company_about_image'] ?? ''" :pending="$uploads['theme_company_about_image'] ?? null" />
            </div>

            <div class="space-y-5">
                <x-admin-locale-panel code="en" class="space-y-5">
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_company_about_title" placeholder="A team that cares about your outcome" /></flux:field>
                    <flux:field><flux:label badge="en">Text</flux:label><flux:textarea wire:model="settings.theme_company_about_text" class="h-36" /></flux:field>
                </x-admin-locale-panel>
                <x-admin-locale-panel code="bn" class="space-y-5">
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_company_about_title_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Text</flux:label><flux:textarea wire:model="settings.theme_company_about_text_bn" class="h-36" /></flux:field>
                </x-admin-locale-panel>
            </div>
        </div>
    </x-admin-collapse-section>

    {{-- ══ Products ══ --}}
    <x-admin-collapse-section icon="cube" title="Products" description="Ready-made products, shown as tabs that move on by themselves." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_products_title" placeholder="Software built around real business needs." /></flux:field>
                <flux:field><flux:label badge="en">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_products_text" placeholder="" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_products_title_bn" /></flux:field>
                <flux:field><flux:label badge="bn">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_products_text_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_products"
                empty-title="No products yet" empty-hint="The section stays hidden until you add one." add-label="Add product" :max="8" :columns="1"
                :fields="[
                    ['name' => 'name', 'label' => 'Product name', 'placeholder' => 'Hotel Booking System', 'wide' => true],
                    ['name' => 'tagline', 'label' => 'Short line', 'placeholder' => 'Reservations & hotel operations', 'wide' => true],
                    ['name' => 'image', 'label' => 'Picture', 'type' => 'media', 'pickerLabel' => 'Picture', 'sizeHint' => '2:1, roughly 1200 × 600'],
                    ['name' => 'kicker', 'label' => 'Small label', 'placeholder' => 'For connected hotel operations', 'wide' => true],
                    ['name' => 'title', 'label' => 'Headline', 'placeholder' => 'Manage every booking.', 'wide' => true],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                    ['name' => 'features', 'label' => 'Features, separated by commas', 'type' => 'textarea', 'placeholder' => 'Reservations, Payments, Reports'],
                    ['name' => 'url', 'label' => 'Link (optional)', 'placeholder' => 'https://', 'wide' => true],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Services ══ --}}
    <x-admin-collapse-section icon="wrench-screwdriver" title="Services" description="Groups such as Build / Automate / Grow. Single services come from the Services screen and are listed under the groups." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_services_title" placeholder="End-to-end solutions, tailored to your business." /></flux:field>
                <flux:field><flux:label badge="en">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_services_text" placeholder="" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_services_title_bn" /></flux:field>
                <flux:field><flux:label badge="bn">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_services_text_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_service_groups"
                empty-title="No groups yet" empty-hint="The section stays hidden until you add one." add-label="Add group" :max="6" :columns="1"
                :fields="[
                    ['name' => 'title', 'label' => 'Group', 'placeholder' => 'Build', 'wide' => true],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                    ['name' => 'items', 'label' => 'Services, one per line (Name or Name | link)', 'type' => 'textarea', 'placeholder' => 'Web Development'],
                    ['name' => 'image', 'label' => 'First picture', 'type' => 'media', 'pickerLabel' => 'First picture', 'sizeHint' => '4:5, roughly 800 × 1000'],
                    ['name' => 'image2', 'label' => 'Second picture', 'type' => 'media', 'pickerLabel' => 'Second picture', 'sizeHint' => '4:5, roughly 800 × 1000'],
                    ['name' => 'url', 'label' => 'Link (optional)', 'placeholder' => 'https://', 'wide' => true],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Work and news headings ══ --}}
    <x-admin-collapse-section icon="photo" title="Work and news headings" description="Projects and case studies come from the Portfolio screens, news from Posts." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_work_title" placeholder="Selected work" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_work_title_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_case_studies_title" placeholder="Results we delivered" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_case_studies_title_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_news_title" placeholder="Latest from the blog" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_news_title_bn" /></flux:field>
            </x-admin-locale-panel>
        </div>
    </x-admin-collapse-section>

    {{-- ══ Why us ══ --}}
    <x-admin-collapse-section icon="sparkles" title="Why us" description="The points you want remembered, as cards." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_why_title" placeholder="The right foundation for what comes next." /></flux:field>
                <flux:field><flux:label badge="en">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_why_text" placeholder="" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_why_title_bn" /></flux:field>
                <flux:field><flux:label badge="bn">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_why_text_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_highlights"
                empty-title="No points yet" empty-hint="The section stays hidden until you add one." add-label="Add point" :max="9" :columns="1"
                :fields="[
                    ['name' => 'title', 'label' => 'Point', 'placeholder' => '10+ years of experience', 'wide' => true],
                    ['name' => 'description', 'label' => 'Detail (optional)', 'type' => 'textarea'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Our process ══ --}}
    <x-admin-collapse-section icon="arrow-path" title="Our process" description="How a project goes from idea to launch." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_process_title" placeholder="A clear path. A shared direction." /></flux:field>
                <flux:field><flux:label badge="en">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_process_text" placeholder="" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_process_title_bn" /></flux:field>
                <flux:field><flux:label badge="bn">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_process_text_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_process"
                empty-title="No steps yet" empty-hint="The section stays hidden until you add one." add-label="Add step" :max="8" :columns="1"
                :fields="[
                    ['name' => 'title', 'label' => 'Step', 'placeholder' => 'Discovery', 'wide' => true],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                    ['name' => 'image', 'label' => 'Picture (optional)', 'type' => 'media', 'pickerLabel' => 'Picture (optional)', 'sizeHint' => '14:9, roughly 1300 × 840'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Team ══ --}}
    <x-admin-collapse-section icon="user-group" title="Team" description="The people behind the work." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_team_title" placeholder="Meet the team" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_team_title_bn" /></flux:field>
            </x-admin-locale-panel>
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
    <x-admin-collapse-section icon="chat-bubble-left-right" title="Testimonials" description="What clients say about you. Four or more slide by themselves." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_testimonials_title" placeholder="What our clients say" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_testimonials_title_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_testimonials"
                empty-title="No testimonials yet" empty-hint="The section stays hidden until you add one." add-label="Add testimonial" :max="12" :columns="2"
                :fields="[
                    ['name' => 'title', 'label' => 'Headline (optional)', 'placeholder' => 'A better booking experience', 'wide' => true],
                    ['name' => 'quote', 'label' => 'Quote', 'type' => 'textarea'],
                    ['name' => 'author', 'label' => 'Name', 'wide' => true],
                    ['name' => 'role', 'label' => 'Role, Company', 'wide' => true],
                    ['name' => 'logo', 'label' => 'Photo or logo (optional)', 'type' => 'media', 'pickerLabel' => 'Photo or logo (optional)', 'sizeHint' => 'Square, roughly 200 × 200'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ FAQ ══ --}}
    <x-admin-collapse-section icon="question-mark-circle" title="FAQ" description="Questions visitors ask before they contact you." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_faq_title" placeholder="Questions? Start here." /></flux:field>
                <flux:field><flux:label badge="en">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_faq_text" placeholder="" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_faq_title_bn" /></flux:field>
                <flux:field><flux:label badge="bn">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_faq_text_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_faqs"
                empty-title="No questions yet" empty-hint="The section stays hidden until you add one." add-label="Add question" :max="15" :columns="1"
                :fields="[
                    ['name' => 'question', 'label' => 'Question', 'wide' => true],
                    ['name' => 'answer', 'label' => 'Answer', 'type' => 'textarea'],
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

    {{-- ══ Contact and header button ══ --}}
    <x-admin-collapse-section icon="envelope" title="Contact and header button" description="Email, phone and address come from Settings → General." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_contact_title" placeholder="Let’s work together" /></flux:field>
                <flux:field><flux:label badge="en">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_contact_text" placeholder="Tell us about your project and we will get back to you." /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_contact_title_bn" /></flux:field>
                <flux:field><flux:label badge="bn">Section text</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_contact_text_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="en"><flux:field><flux:label badge="en">Header button</flux:label><flux:input wire:model="settings.theme_company_header_cta" placeholder="Contact us" /></flux:field></x-admin-locale-panel>
            <x-admin-locale-panel code="bn"><flux:field><flux:label badge="bn">Header button</flux:label><flux:input wire:model="settings.theme_company_header_cta_bn" /></flux:field></x-admin-locale-panel>
        </div>
    </x-admin-collapse-section>

    {{-- ══ Offices ══ --}}
    <x-admin-collapse-section icon="globe-alt" title="Offices" description="Where you are, on the dark band above the footer." :locales="['en', 'bn']">
        <div class="space-y-5 p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="en">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_offices_title" placeholder="Our offices" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 gap-5">
                <flux:field><flux:label badge="bn">Section title</flux:label><flux:textarea rows="2" wire:model="settings.theme_company_offices_title_bn" /></flux:field>
            </x-admin-locale-panel>
            <x-admin-repeatable-fields :repeaters="$repeaters" :modal="true" setting-key="theme_company_offices"
                empty-title="No offices yet" empty-hint="The section stays hidden until you add one." add-label="Add office" :max="8" :columns="1"
                :fields="[
                    ['name' => 'country', 'label' => 'Country or city', 'placeholder' => 'Bangladesh'],
                    ['name' => 'label', 'label' => 'Small label', 'placeholder' => 'Headquarters'],
                    ['name' => 'address', 'label' => 'Address', 'type' => 'textarea'],
                    ['name' => 'phone', 'label' => 'Phone', 'placeholder' => '+880'],
                ]" />
        </div>
    </x-admin-collapse-section>
</div>
