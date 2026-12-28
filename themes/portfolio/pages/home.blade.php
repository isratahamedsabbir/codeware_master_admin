{{--
    Portfolio — the one-pager's content, shown under Page Settings → Home.

    Profile, Sections, Projects, Experience, Skills, Testimonials, Education and
    Certifications are the home page's own content, each one a collapse card in
    the Page Settings card; only Typography (the global look) stays in settings.blade.php.

    Included by the Theme Settings screen's Page Settings card when a theme ships
    a page-settings.blade.php at its root. Binds to the screen's `$settings` bag
    (scalars), `$repeaters` bag (lists) and `$uploads` (direct file uploads), and
    is saved by its one Save Changes bar. Everything else about how these fields
    are declared, discovered and capped is unchanged: see the notes that used to
    head settings.blade.php, now kept in git history, and
    App\Livewire\Admin\ThemeSettings\Index.

    Read back by the one-pager through Themes\Portfolio\Support\PortfolioProfile.
--}}
<div wire:key="portfolio-home-content" class="space-y-3">
    {{-- ══ Profile ═══════════════════════════════════════════════════════ --}}
    {{-- Both panels stay mounted (x-show) so the media picker keeps its Livewire
         binding while switching tabs; the last tab is remembered per browser. --}}
    <x-admin-collapse-section icon="user-circle" title="Profile" description="Your name, role, photo, tagline and résumé." :locales="['en', 'bn']">
        {{-- Direct uploads rather than Media Library pickers: a new file
             replaces the old one and the old file is deleted on save
             (see App\Livewire\Admin\ThemeSettings\Index::saveUploads()). --}}
        <div class="grid grid-cols-1 items-start gap-6 p-5 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <x-admin-theme-upload upload-key="theme_portfolio_photo" type="image" label="Hero Photo"
                hint="Without a photo the hero shows your initials on a tinted panel, so the page still reads as finished."
                size-hint="Portrait, roughly 4:5"
                :value="$settings['theme_portfolio_photo'] ?? ''" :pending="$uploads['theme_portfolio_photo'] ?? null" />

            {{-- One grid, one row-gap: the fields used to sit in stacked wrappers whose
                 spacing added up differently row to row. --}}
            <div class="grid grid-cols-1 content-start items-start gap-5 sm:grid-cols-2">
                <x-admin-locale-panel code="en" class="grid grid-cols-1 content-start items-start gap-5 sm:col-span-2 sm:grid-cols-2">
                    <flux:field>
                        <flux:label badge="en">Display Name<x-field-hint text="Leave blank to use the site name from Settings." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_name" placeholder="e.g. Sabbir Hossain" />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="en">Role<x-field-hint text="The line under your name." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_hero_title" placeholder="Full Stack Developer" />
                    </flux:field>

                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">Tagline<x-field-hint text="One or two sentences on what you build." /></flux:label>
                        <flux:textarea wire:model="settings.theme_portfolio_hero_tagline" class="h-24" placeholder="Building fast, reliable, and scalable web applications with modern tools." />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="en">Location<x-field-hint text="Shown under the tagline and in the contact card." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_location" placeholder="e.g. Dhaka, Bangladesh" />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="en">Availability<x-field-hint text="The status pill in the hero. Blank hides it." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_availability" placeholder="Available for new projects" />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="en">Résumé Button Label</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_resume_label" placeholder="Download CV" />
                    </flux:field>
                </x-admin-locale-panel>

                <x-admin-locale-panel code="bn" class="grid grid-cols-1 content-start items-start gap-5 sm:col-span-2 sm:grid-cols-2">
                    <flux:field>
                        <flux:label badge="bn">Display Name<x-field-hint text="Bangla name. Blank falls back to the English one." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_name_bn" placeholder="নাম" />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="bn">Role<x-field-hint text="The line under your name. Blank falls back to English." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_hero_title_bn" placeholder="পদবি" />
                    </flux:field>

                    <flux:field class="sm:col-span-2">
                        <flux:label badge="bn">Tagline<x-field-hint text="One or two sentences on what you build." /></flux:label>
                        <flux:textarea wire:model="settings.theme_portfolio_hero_tagline_bn" class="h-24" placeholder="সংক্ষিপ্ত পরিচিতি" />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="bn">Location<x-field-hint text="Shown under the tagline and in the contact card." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_location_bn" placeholder="যেমন: ঢাকা, বাংলাদেশ" />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="bn">Availability<x-field-hint text="The status pill in the hero. Blank hides it." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_availability_bn" placeholder="নতুন প্রজেক্টের জন্য উপলব্ধ" />
                    </flux:field>

                    <flux:field>
                        <flux:label badge="bn">Résumé Button Label</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_resume_label_bn" placeholder="সিভি ডাউনলোড" />
                    </flux:field>
                </x-admin-locale-panel>

                <x-admin-theme-upload upload-key="theme_portfolio_resume_url" type="pdf" label="Résumé (PDF)"
                    hint="No file hides the download button."
                    :value="$settings['theme_portfolio_resume_url'] ?? ''" :pending="$uploads['theme_portfolio_resume_url'] ?? null" />
            </div>
        </div>
    </x-admin-collapse-section>

    {{-- ══ Sections ══════════════════════════════════════════════════════ --}}
    <x-admin-collapse-section icon="squares-2x2" title="Sections" description="The stats strip and which sections the page shows.">
        <div class="space-y-8 p-5">
            <x-admin-repeatable-fields
                :repeaters="$repeaters"
                :modal="true"
                setting-key="theme_portfolio_stats"
                empty-title="No stats yet"
                empty-hint="The strip is hidden until you add at least one."
                add-label="Add stat"
                :max="4"
                :columns="2"
                :fields="[
                    ['name' => 'value', 'label' => 'Value', 'placeholder' => '5+'],
                    ['name' => 'label', 'label' => 'Label', 'placeholder' => 'Years experience'],
                ]" />

            {{-- Services used to be a second repeater on this screen, right under
                 the stats. They are not any more: a service is something bookable,
                 so it has to be a real Service row that a booking can point a
                 foreign key at — and that is edited under Services in the admin.
                 Left in place, the two were about to disagree, with a service
                 edited in one place and not the other. So the repeater and
                 PortfolioProfile::services() were removed rather than kept as a
                 second source. "What I do" on the storefront now renders the
                 active Service rows and hands each one a booking form. --}}
        </div>
    </x-admin-collapse-section>


    {{-- ══ Projects ════════════════════════════════════════════════════════ --}}
    {{-- Projects are real records (Admin → Portfolio → Projects), shared with the
         Company theme; this screen only points there. The section's heading
         text is under Section headings below. --}}
    <x-admin-collapse-section icon="folder" title="Projects" description="The work you show.">
        <div class="space-y-3 p-5">
            <p class="text-sm text-slate-600">
                Projects are managed in the admin panel, not here: add, edit, reorder, feature or switch them off under
                <strong>Portfolio → Projects</strong>. Only <strong>Active</strong> projects appear on the home page, and the section stays hidden until there is one.
            </p>
            @if (\Illuminate\Support\Facades\Route::has('admin.portfolio.projects'))
                <a href="{{ route('admin.portfolio.projects') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
                    <flux:icon.briefcase class="size-4" /> Manage projects
                </a>
            @endif
        </div>
    </x-admin-collapse-section>

    {{-- ══ Experience ══════════════════════════════════════════════════════ --}}
    <x-admin-collapse-section icon="briefcase" title="Experience" description="Where you have worked.">

        <div class="space-y-8 p-5">
            <x-admin-repeatable-fields
                :repeaters="$repeaters"
                :modal="true"
                setting-key="theme_portfolio_experiences"
                empty-title="No experience yet"
                empty-hint="The timeline stays hidden until you add one."
                add-label="Add role"
                :max="12"
                :columns="2"
                :fields="[
                    ['name' => 'role', 'label' => 'Role', 'placeholder' => 'Backend Developer', 'wide' => true],
                    ['name' => 'company', 'label' => 'Company', 'placeholder' => 'Company name (optional)', 'wide' => true],
                    ['name' => 'period', 'label' => 'Period', 'placeholder' => '2022 — 2024', 'wide' => true],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => 'What you owned, and what it changed.'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Core stack ══════════════════════════════════════════════════════ --}}
    <x-admin-collapse-section icon="bolt" title="Core stack" description="The short row of tools under the hero buttons.">

        <div class="p-5">
            <x-admin-repeatable-fields
                :repeaters="$repeaters"
                :modal="true"
                setting-key="theme_portfolio_core_stack"
                empty-title="No items yet"
                empty-hint="Until you add one, the first six skills are shown."
                add-label="Add stack item"
                :max="10"
                :columns="2"
                :fields="[
                    ['name' => 'name', 'label' => 'Name', 'placeholder' => 'Laravel'],
                    ['name' => 'icon', 'label' => 'Icon', 'placeholder' => '🔴'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Skills ══════════════════════════════════════════════════════════ --}}
    <x-admin-collapse-section icon="sparkles" title="Skills" description="What you are good at.">

        <div class="p-5">
            <x-admin-repeatable-fields
                :repeaters="$repeaters"
                :modal="true"
                setting-key="theme_portfolio_skills"
                empty-title="No skills yet"
                empty-hint="The whole section stays hidden until you add one."
                add-label="Add skill"
                :max="40"
                :columns="2"
                :fields="[
                    ['name' => 'name', 'label' => 'Skill', 'placeholder' => 'Laravel'],
                    ['name' => 'group', 'label' => 'Group', 'placeholder' => 'Backend'],
                    ['name' => 'icon', 'label' => 'Icon', 'placeholder' => '🔴'],
                    ['name' => 'description', 'label' => 'Description', 'placeholder' => 'Framework of choice'],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Testimonials ═════════════════════════════════════════════════════ --}}
    <x-admin-collapse-section icon="chat-bubble-left-right" title="Testimonials" description="What clients say.">

        <div class="p-5">
            <x-admin-repeatable-fields
                :repeaters="$repeaters"
                :modal="true"
                setting-key="theme_portfolio_testimonials"
                empty-title="No testimonials yet"
                empty-hint="The section stays hidden until you add one."
                add-label="Add testimonial"
                :max="12"
                :columns="2"
                :fields="[
                    ['name' => 'quote', 'label' => 'Quote', 'type' => 'textarea', 'placeholder' => 'What they said about the work.'],
                    ['name' => 'name', 'label' => 'Name', 'placeholder' => 'Client name', 'wide' => true],
                    ['name' => 'role', 'label' => 'Role / company', 'placeholder' => 'Founder, Acme Ltd', 'wide' => true],
                    ['name' => 'rating', 'label' => 'Rating (1-5)', 'placeholder' => '5', 'wide' => true],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Education ════════════════════════════════════════════════════ --}}
    {{-- Education and Certifications were one Credentials panel holding two
         lists side by side, and that was the one panel on this screen where the
         field labels alone did not say what belonged in them: "Degree /
         Qualification" and "Certification" are the same kind of thing — a
         course, a period, a body that issued it — so which list a row was
         heading for came down to which column it sat in. Each is its own panel
         now, and the row index inside the card names it, so neither panel needs
         a heading of its own: the menu already says which one you are looking
         at, and a second copy above the card only pushed the rows down. Each
         list may be left empty — it hides itself on the public page rather than
         printing an empty heading, so a portfolio with only education never has
         to invent certifications. --}}
    <x-admin-collapse-section icon="academic-cap" title="Education" description="Your studies.">
        <div class="p-5">
            <x-admin-repeatable-fields
                :repeaters="$repeaters"
                :modal="true"
                setting-key="theme_portfolio_education"
                empty-title="No education yet"
                add-label="Add qualification"
                :max="8"
                :columns="2"
                :fields="[
                    ['name' => 'title', 'label' => 'Degree / Qualification', 'placeholder' => 'B.Sc. in Computer Science', 'wide' => true],
                    ['name' => 'period', 'label' => 'Period', 'placeholder' => '2018 — 2022', 'wide' => true],
                    ['name' => 'description', 'label' => 'Institution', 'placeholder' => 'University name', 'wide' => true],
                ]" />
        </div>
    </x-admin-collapse-section>

    {{-- ══ Certifications ════════════════════════════════════════════════ --}}
    {{-- No heading of its own: the menu already names this section and the
         repeater card below repeats the label inside it, so a third copy above
         the card said the same word twice and pushed the rows down. --}}
    <x-admin-collapse-section icon="check-badge" title="Certifications" description="Certificates you hold.">
        <div class="p-5">
            <x-admin-repeatable-fields
                :repeaters="$repeaters"
                :modal="true"
                setting-key="theme_portfolio_certifications"
                empty-title="No certifications yet"
                add-label="Add certification"
                :max="12"
                :columns="2"
                :fields="[
                    ['name' => 'title', 'label' => 'Certification', 'placeholder' => 'AWS Certified Developer', 'wide' => true],
                    ['name' => 'period', 'label' => 'Year', 'placeholder' => '2024', 'wide' => true],
                    ['name' => 'description', 'label' => 'Issuer', 'placeholder' => 'Amazon Web Services', 'wide' => true],
                ]" />
        </div>
    </x-admin-collapse-section>
    {{-- ══ Footer ═══════════════════════════════════════════════════════ --}}
    <x-admin-collapse-section icon="rectangle-group" title="Footer" description="The words in the footer. Also editable on the site itself in Edit mode." :locales="['en', 'bn']">
        <div class="p-5">
            <x-admin-locale-panel code="en" class="grid grid-cols-1 items-start gap-5 sm:grid-cols-2">
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">About text<x-field-hint text="Blank uses the hero tagline." /></flux:label>
                        <flux:textarea wire:model="settings.theme_portfolio_footer_about" />
                    </flux:field>
                    <flux:field>
                        <flux:label badge="en">Quick links heading</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_links_title" />
                    </flux:field>
                    <flux:field>
                        <flux:label badge="en">Social links heading</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_elsewhere_title" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="en">Copyright line<x-field-hint text="{year} and {name} are filled in automatically." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_copyright" />
                    </flux:field>
                    <flux:field>
                        <flux:label badge="en">Back-to-top label</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_top_label" />
                    </flux:field>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="grid grid-cols-1 items-start gap-5 sm:grid-cols-2">
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="bn">About text<x-field-hint text="Blank uses the hero tagline." /></flux:label>
                        <flux:textarea wire:model="settings.theme_portfolio_footer_about_bn" />
                    </flux:field>
                    <flux:field>
                        <flux:label badge="bn">Quick links heading</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_links_title_bn" />
                    </flux:field>
                    <flux:field>
                        <flux:label badge="bn">Social links heading</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_elsewhere_title_bn" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label badge="bn">Copyright line<x-field-hint text="{year} and {name} are filled in automatically." /></flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_copyright_bn" />
                    </flux:field>
                    <flux:field>
                        <flux:label badge="bn">Back-to-top label</flux:label>
                        <flux:input wire:model="settings.theme_portfolio_footer_top_label_bn" />
                    </flux:field>
            </x-admin-locale-panel>
        </div>
    </x-admin-collapse-section>
    {{-- ══ Section headings ═════════════════════════════════════════════ --}}
    <x-admin-collapse-section icon="bars-3-bottom-left" title="Section headings" description="The label, title and subtitle over each section. Blank keeps the shipped wording. Also editable on the site itself." :locales="['en', 'bn']">
        <div class="p-5">
            <x-admin-locale-panel code="en" class="space-y-6">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Services</p>
                    <flux:field><flux:label badge="en">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_services_eyebrow" /></flux:field>
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_services_title" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="en">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_services_subtitle" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Projects</p>
                    <flux:field><flux:label badge="en">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_projects_eyebrow" /></flux:field>
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_projects_title" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="en">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_projects_subtitle" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Experience</p>
                    <flux:field><flux:label badge="en">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_experience_eyebrow" /></flux:field>
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_experience_title" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="en">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_experience_subtitle" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Technology</p>
                    <flux:field><flux:label badge="en">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_technology_eyebrow" /></flux:field>
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_technology_title" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="en">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_technology_subtitle" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Testimonials</p>
                    <flux:field><flux:label badge="en">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_testimonials_eyebrow" /></flux:field>
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_testimonials_title" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="en">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_testimonials_subtitle" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Contact</p>
                    <flux:field><flux:label badge="en">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_contact_eyebrow" /></flux:field>
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_contact_title" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="en">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_contact_subtitle" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Writing</p>
                    <flux:field><flux:label badge="en">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_writing_eyebrow" /></flux:field>
                    <flux:field><flux:label badge="en">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_writing_title" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="en">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_writing_subtitle" /></flux:field>
                </div>
            </x-admin-locale-panel>
            <x-admin-locale-panel code="bn" class="space-y-6">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Services</p>
                    <flux:field><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_services_eyebrow_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_services_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_services_subtitle_bn" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Projects</p>
                    <flux:field><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_projects_eyebrow_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_projects_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_projects_subtitle_bn" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Experience</p>
                    <flux:field><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_experience_eyebrow_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_experience_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_experience_subtitle_bn" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Technology</p>
                    <flux:field><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_technology_eyebrow_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_technology_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_technology_subtitle_bn" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Testimonials</p>
                    <flux:field><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_testimonials_eyebrow_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_testimonials_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_testimonials_subtitle_bn" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Contact</p>
                    <flux:field><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_contact_eyebrow_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_contact_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_contact_subtitle_bn" /></flux:field>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="text-xs font-semibold text-zinc-500 sm:col-span-2">Writing</p>
                    <flux:field><flux:label badge="bn">Small label</flux:label><flux:input wire:model="settings.theme_portfolio_section_writing_eyebrow_bn" /></flux:field>
                    <flux:field><flux:label badge="bn">Title</flux:label><flux:input wire:model="settings.theme_portfolio_section_writing_title_bn" /></flux:field>
                    <flux:field class="sm:col-span-2"><flux:label badge="bn">Subtitle</flux:label><flux:input wire:model="settings.theme_portfolio_section_writing_subtitle_bn" /></flux:field>
                </div>
            </x-admin-locale-panel>
        </div>
    </x-admin-collapse-section>
</div>
