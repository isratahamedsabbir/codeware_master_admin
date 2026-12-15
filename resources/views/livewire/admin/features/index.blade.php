@php
    // CMS is switched on Settings → Widgets, not here (see Settings\Index::updatedCmsEnabled()).
    $all = \Illuminate\Support\Arr::except(\App\Support\Features::ALL, ['cms']);
    $parents = \App\Support\Features::PARENTS;

    // Presentation only: which section each feature is listed under. A key that is
    // not mapped here still shows up, under "Other", so a new feature is never lost.
    $groups = [
        'Content & Pages' => ['pages', 'blog', 'media-library', 'file-manager', 'menu', 'about'],
        'Catalog & Commerce' => ['products', 'attributes', 'brands', 'services', 'bookings', 'orders', 'discounts', 'flash-deals', 'vouchers', 'advertisements'],
        'Taxonomy' => ['types', 'categories', 'tags', 'groups'],
        'Engagement & Communication' => ['contacts', 'comments', 'reviews', 'newsletter', 'chat', 'careers', 'email-templates'],
        'Localization' => ['localization', 'location'],
        'Advance Tools' => ['advance', 'password-generator', 'json-formatter', 'text-cleaner', 'calendar', 'image-editor'],
        'System & Developer' => ['access-control', 'audit-log', 'plugins', 'env', 'theme-settings', 'developer-guide'],
    ];

    // One plain-language line + an icon per feature, so the card says what switching it
    // off actually removes. A key missing here still renders (no icon/line), never breaks.
    $meta = [
        'pages' => ['document-text', 'Build and edit website pages such as Home, Contact or Terms.'],
        'blog' => ['newspaper', 'Write and publish blog posts / news articles.'],
        'media-library' => ['photo', 'Upload and reuse images and files across the site.'],
        'file-manager' => ['folder', 'Browse and manage uploaded server files and folders.'],
        'menu' => ['bars-3', 'Create the header and footer navigation menus.'],
        'about' => ['information-circle', 'Company information page (story, team, mission).'],
        'products' => ['shopping-bag', 'Sell items: product list, prices, stock and images.'],
        'attributes' => ['adjustments-horizontal', 'Product options such as Color or Size used for variations.'],
        'bookings' => ['calendar-days', 'Inbox for service requests; off also removes the storefront "Request This" form.'],
        'brands' => ['building-storefront', 'Group products by brand and show brand pages.'],
        'services' => ['wrench-screwdriver', 'List the services your company offers.'],
        'orders' => ['receipt-percent', 'Customer orders, invoices and sales reports.'],
        'discounts' => ['tag', 'Percentage or fixed price cuts on products.'],
        'flash-deals' => ['bolt', 'Time-limited sales with their own storefront page.'],
        'vouchers' => ['gift', 'Gift vouchers customers can buy or redeem.'],
        'advertisements' => ['megaphone', 'Banners and ad slots shown on the storefront.'],
        'types' => ['squares-2x2', 'Splits Categories, Tags and Brands into product / post sets.'],
        'categories' => ['rectangle-stack', 'Organise posts and products into categories.'],
        'tags' => ['tag', 'Label posts and products with keywords.'],
        'groups' => ['queue-list', 'Named groups under a type, used by the Media Library gallery.'],
        'contacts' => ['envelope', 'Messages sent through the website contact form.'],
        'comments' => ['chat-bubble-left-right', 'Visitor comments on posts, products and services.'],
        'reviews' => ['star', 'Star ratings and reviews from customers.'],
        'newsletter' => ['envelope', 'Collect and manage newsletter subscribers.'],
        'chat' => ['chat-bubble-left-right', 'Live chat between visitors and your team.'],
        'careers' => ['briefcase', 'Job posts, applications and the public careers page.'],
        'email-templates' => ['document-text', 'Edit the emails the system sends automatically.'],
        'localization' => ['language', 'Languages and translations (e.g. English / Bangla).'],
        'location' => ['map-pin', 'Countries, divisions, districts and upazilas for addresses.'],
        'advance' => ['cog-6-tooth', 'Sitemap, Robots.txt and the small tools below.'],
        'password-generator' => ['key', 'Generate strong random passwords.'],
        'json-formatter' => ['code-bracket', 'Pretty-print and validate JSON.'],
        'text-cleaner' => ['scissors', 'Strip extra spaces and formatting from text.'],
        'calendar' => ['calendar-days', 'Personal reminders and day badges.'],
        'image-editor' => ['photo', 'Crop, resize and adjust images from the gallery.'],
        'access-control' => ['shield-check', 'Users, roles and permissions: who can do what.'],
        'audit-log' => ['clipboard-document-list', 'History of who changed what in the admin panel.'],
        'plugins' => ['puzzle-piece', 'Install and manage add-on plugin modules.'],
        'env' => ['command-line', 'App, maintenance and API settings for developers.'],
        'theme-settings' => ['paint-brush', 'Change the site theme, colours and page content.'],
        'developer-guide' => ['book-open', 'In-panel documentation and its help links.'],
    ];

    $mapped = collect($groups)->flatten()->all();
    $leftover = array_values(array_diff(array_keys($all), $mapped));

    if ($leftover !== []) {
        $groups['Other'] = $leftover;
    }

    $total = count($all);
    $on = collect($all)->keys()->filter(fn ($k) => $features[$k] ?? false)->count();
@endphp

<div class="max-w-[1600px]" x-data="{ q: '', f: 'all' }">
    {{-- Summary + search --}}
    @php $pct = $total > 0 ? (int) round($on / $total * 100) : 0; @endphp
    <div class="mb-6 rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Feature management') }}</h2>
                <p class="mt-0.5 text-sm text-zinc-500">{{ __('Turn modules on or off. Disabled modules disappear from the admin menu and the storefront.') }}</p>
            </div>

            <div class="relative w-full lg:w-80 lg:shrink-0">
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                <input type="search" x-model="q" placeholder="{{ __('Search features...') }}"
                    class="w-full rounded-lg border border-zinc-200 bg-white py-2 pl-9 pr-3 text-sm text-zinc-700 placeholder-zinc-400 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary dark:border-zinc-700 dark:bg-zinc-800/40 dark:text-zinc-200" />
            </div>
        </div>

        <div class="mt-4 flex flex-col gap-3 border-t border-zinc-100 pt-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:gap-6">
            <div class="flex shrink-0 items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-200">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span>{{ $on }} {{ __('enabled') }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-600 ring-1 ring-zinc-200">
                    <span class="size-1.5 rounded-full bg-zinc-400"></span>{{ $total - $on }} {{ __('disabled') }}
                </span>
                <span class="text-xs text-zinc-400">{{ __('of') }} {{ $total }} {{ __('modules') }}</span>
            </div>
            <div class="flex min-w-0 flex-1 items-center gap-3" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $pct }}%"></div>
                </div>
                <span class="w-9 text-right text-xs font-medium tabular-nums text-zinc-500">{{ $pct }}%</span>
            </div>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
            <span class="text-xs font-medium text-zinc-500">{{ __('Show') }}:</span>
            @foreach (['all' => __('All'), 'on' => __('Enabled'), 'off' => __('Disabled')] as $fv => $fl)
                <button type="button" x-on:click="f = '{{ $fv }}'"
                    x-bind:class="f === '{{ $fv }}' ? 'bg-primary text-white border-primary' : 'bg-white text-zinc-600 border-zinc-200 hover:border-primary/40 dark:bg-zinc-800/40 dark:text-zinc-300 dark:border-zinc-700'"
                    class="rounded-full border px-3 py-1 text-xs font-medium transition">{{ $fl }}</button>
            @endforeach
            <span class="ml-auto hidden text-xs text-zinc-400 sm:inline">{{ __('Changes save instantly — no Save button needed.') }}</span>
        </div>
    </div>

    {{-- Sections --}}
    <div class="space-y-8">
        @foreach ($groups as $groupLabel => $keys)
            @php
                $keys = array_values(array_filter($keys, fn ($k) => isset($all[$k])));
                $groupOn = collect($keys)->filter(fn ($k) => $features[$k] ?? false)->count();
                $haystack = collect($keys)->map(fn ($k) => strtolower($all[$k].' '.$k))->values()->all();
            @endphp
            @continue($keys === [])

            <section x-show="(! q || @js($haystack).some(t => t.includes(q.toLowerCase()))) && (f === 'all' || (f === 'on' && {{ $groupOn }} > 0) || (f === 'off' && {{ count($keys) - $groupOn }} > 0))">
                <div class="mb-3 flex items-center gap-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">{{ __($groupLabel) }}</h2>
                    <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-500 dark:bg-zinc-700/50">
                        {{ $groupOn }}/{{ count($keys) }}
                    </span>
                    <div class="h-px flex-1 bg-zinc-200 dark:bg-zinc-700"></div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($keys as $key)
                        @php
                            $label = $all[$key];
                            $parent = $parents[$key] ?? null;
                            $parentOff = $parent !== null && ! ($features[$parent] ?? true);
                            // "Blog (Posts)" -> title "Blog", hint "Posts"; a label without parentheses has no hint.
                            $title = trim(preg_replace('/\s*\(.*\)\s*$/', '', $label));
                            $hint = preg_match('/\((.*)\)\s*$/', $label, $m) ? $m[1] : null;
                            $isOn = (bool) ($features[$key] ?? false);
                        @endphp

                        <label wire:key="feature-{{ $key }}" data-feature
                            x-show="(! q || @js(strtolower($label.' '.$key.' '.($meta[$key][1] ?? ''))).includes(q.toLowerCase())) && (f === 'all' || f === '{{ $isOn ? 'on' : 'off' }}')"
                            class="group flex cursor-pointer flex-col gap-3 rounded-xl border bg-white p-4 shadow-sm transition
                                {{ $isOn && ! $parentOff ? 'border-primary/30 ring-1 ring-primary/10' : 'border-zinc-200 dark:border-zinc-700' }}
                                hover:border-primary/40 hover:shadow dark:bg-zinc-800/40
                                {{ $parentOff ? 'opacity-60' : '' }}">
                            <span class="flex items-start gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $isOn && ! $parentOff ? 'bg-primary/10 text-primary' : 'bg-zinc-100 text-zinc-400 dark:bg-zinc-700/50' }}">
                                    <flux:icon :name="$meta[$key][0] ?? 'puzzle-piece'" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ __($title) }}</span>
                                    <span class="mt-0.5 block text-xs leading-relaxed text-zinc-500">
                                        {{ __($meta[$key][1] ?? ($hint ?? '')) }}
                                    </span>
                                </span>
                                <flux:switch wire:model.live="features.{{ $key }}" aria-label="{{ $title }}" class="mt-0.5 shrink-0" />
                            </span>

                            <span class="flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-700/60">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold {{ $isOn && ! $parentOff ? 'text-emerald-600' : 'text-zinc-400' }}">
                                    <span class="size-1.5 rounded-full {{ $isOn && ! $parentOff ? 'bg-emerald-500' : 'bg-zinc-300' }}"></span>
                                    {{ $isOn ? __('On') : __('Off') }}
                                </span>

                                @if ($parent !== null)
                                    <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-medium
                                        {{ $parentOff ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-700/50' }}">
                                        <flux:icon.link class="size-3" />
                                        {{ $parentOff
                                            ? __('Turn on :parent first — hidden until then', ['parent' => __(trim(preg_replace('/\s*\(.*\)\s*$/', '', $all[$parent])))])
                                            : __('Part of :parent', ['parent' => __(trim(preg_replace('/\s*\(.*\)\s*$/', '', $all[$parent])))]) }}
                                    </span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
