@php
    // Per-theme preview mockups: each installed theme gets its own miniature
    // browser thumbnail (kept in sync with the actual templates).

    $previews = [
        'classic_ecommerce' => [
            'bg'    => 'bg-[#f2f4f8]',
            'nav'   => 'bg-[#045b30]',
            'trim'  => 'text-[#045b30]',
            'hero'  => 'from-[#045b30] to-emerald-800',
            'cta'   => 'bg-white text-[#045b30]',
        ],
        'modern_ecommerce' => [
            'bg'    => 'bg-white',
            'nav'   => 'bg-white border-b border-zinc-200',
            'trim'  => 'text-[#e63946]',
            'hero'  => 'from-zinc-200 to-zinc-400',
            'cta'   => 'bg-[#1a1a1a] text-white',
        ],
        'news' => [
            'bg'    => 'bg-white',
            'nav'   => 'bg-white border-b-2 border-[#b91c1c]',
            'trim'  => 'text-[#b91c1c]',
            'hero'  => 'from-zinc-300 to-zinc-500',
            'cta'   => 'bg-[#b91c1c] text-white',
        ],
        'portfolio' => [
            'bg'    => 'bg-[#06080f]',
            'nav'   => 'bg-[#0b0f1a]',
            'trim'  => 'text-indigo-400',
            'hero'  => 'from-indigo-500 to-cyan-400',
            'cta'   => 'bg-indigo-500 text-white',
        ],
        'company' => [
            'bg'    => 'bg-white',
            'nav'   => 'bg-[#0f172a]',
            'trim'  => 'text-[#2563eb]',
            'hero'  => 'from-[#2563eb] to-[#1e3a8a]',
            'cta'   => 'bg-[#2563eb] text-white',
        ],
        'video' => [
            'bg'    => 'bg-white',
            'nav'   => 'bg-white border-b border-zinc-200',
            'trim'  => 'text-[#dc2626]',
            'hero'  => 'from-zinc-600 to-zinc-900',
            'cta'   => 'bg-[#dc2626] text-white',
        ],
        'split' => [
            'bg'    => 'bg-[#030617]',
            'nav'   => 'bg-[#030617]',
            'trim'  => 'text-[#00d3b8]',
            'hero'  => 'from-[#0f172a] to-[#1e293b]',
            'cta'   => 'bg-[#00d3b8] text-white',
        ],
        'default' => [
            'bg'    => 'bg-slate-100',
            'nav'   => 'bg-slate-800',
            'trim'  => 'text-primary',
            'hero'  => 'from-[#1e7bc4] to-[#18599c]',
            'cta'   => 'bg-white text-[#1e7bc4]',
        ],
    ];
@endphp

@push('page-header-actions')
    {{-- Plain onclick (same cross-DOM approach as the Media Library's header
         buttons): this is rendered by the layout's header via @push/@stack, so
         it has no wire:id ancestor to call $wire on. The root <div> below
         forwards the event (x-on:open-theme-install.window) to openInstallModal(). --}}
    <flux:button variant="outline" size="sm" icon="arrow-up-tray" onclick="window.dispatchEvent(new CustomEvent('open-theme-install'))">Install Theme</flux:button>

    {{-- Next to Install rather than inside the upload modal: building a theme
         from scratch and adding someone else's are two different jobs, and only
         one of them starts with a zip. --}}
    <flux:button variant="primary" size="sm" icon="plus" onclick="window.dispatchEvent(new CustomEvent('open-theme-create'))">New Theme</flux:button>
@endpush

<div class="space-y-5" x-on:open-theme-install.window="$wire.openInstallModal()" x-on:open-theme-create.window="$wire.openCreateModal()">
    {{-- ── Site Design ──
         The preview grid, and the only place the theme is picked: each card is a
         radio bound to the same `settings.site_theme` the storefront reads, so
         choosing here is choosing the live site, not a separate "editing" state.
         Collapsed on open so the selected theme's own settings sit higher on the
         page; the header still shows what it is and expands in one click. --}}
    <x-admin-section-card plain header-border="border-zinc-100" icon="swatch" title="Site Design"
        description="Preview each installed theme, pick one and press Save on its card to make it live."
        collapsible :collapsed="false">

        {{-- Download failures have nowhere of their own to go now that the actions live
             in the card menus: the menu closes on click-outside, so a message
             rendered inside it would be dismissed before it could be read. Sits
             above the grid instead, where the click that caused it happened. --}}
        @error('themes')
            <p class="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50/70 p-3 text-xs font-medium text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
                <flux:icon.exclamation-triangle class="mt-px size-4 shrink-0" />
                {{ $message }}
            </p>
        @enderror

        {{-- Three columns only once there is genuinely room for them. The sidebar
             eats a fixed 256px, so counting viewport width overstates what the grid
             gets: at 1280px (xl) a three-up row leaves each card ~320px, and the
             footer below stops fitting title, version, badge and tags on one line.
             2xl is the first breakpoint where three cards are actually comfortable,
             so a laptop gets two roomy cards rather than three squeezed ones. --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-3">
            {{-- The live theme leads the grid: it is the one the owner is most likely
                 here to tweak or replace, and it should not sit wherever the
                 folder scan happened to put it. --}}
            @foreach (collect($themes)->sortBy(fn ($label, $slug) => $slug === $activeTheme ? 0 : 1) as $slug => $label)
                @php
                    $selected = ($settings['site_theme'] ?? null) === $slug;
                    $preview = $previews[$slug] ?? $previews['default'];
                @endphp

                <label
                    class="group relative flex cursor-pointer flex-col overflow-hidden rounded-xl border bg-white text-left transition-all duration-150
                        @if ($slug === $activeTheme)
                            {{-- The live theme gets a glow rather than a flat ring:
                                 it is the one card in this grid that is actually
                                 serving the site right now, and that has to read at
                                 a glance from across the room — a 2px outline looks
                                 the same as an unsaved selection did. --}}
                            border-primary shadow-[0_0_0_1px_var(--color-primary),0_0_18px_-2px_color-mix(in_oklab,var(--color-primary),transparent_45%)]
                        @elseif ($selected)
                            {{-- Picked but not saved yet: a plain ring, so it never
                                 gets mistaken for the live theme above. --}}
                            border-primary ring-2 ring-primary/25
                        @else
                            border-zinc-200 hover:border-zinc-300 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800/40 dark:hover:border-zinc-500
                        @endif">

                    <input type="radio" name="site_theme" value="{{ $slug }}"
                        wire:model.live="settings.site_theme" class="sr-only">

                    {{-- Browser chrome --}}
                    <div class="flex items-center gap-1.5 bg-zinc-50 px-3 py-2 dark:bg-zinc-800/70">
                        <span class="size-2 rounded-full bg-rose-400"></span>
                        <span class="size-2 rounded-full bg-amber-400"></span>
                        <span class="size-2 rounded-full bg-emerald-400"></span>
                        <span class="ml-2 flex-1 truncate rounded bg-white px-2 py-0.5 text-[9px] font-medium text-zinc-400 dark:bg-zinc-800">
                            {{ $label }} · preview
                        </span>
                    </div>

                    {{-- Preview pane. h-44 is a fixed height on purpose — every theme
                         has to preview at the same size or the row of cards compares
                         three different-looking screenshots instead of three themes. --}}
                    <div class="relative h-44 shrink-0 overflow-hidden {{ $preview['bg'] }} p-2.5 dark:bg-zinc-900">
                        <div class="flex h-full flex-col gap-1.5">

                            @if (! in_array($slug, ['split', 'video'], true))
                            {{-- Nav bar --}}
                            <div class="flex items-center justify-between rounded-md {{ $preview['nav'] }} px-2.5 py-1.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="size-2.5 rounded-sm bg-white/90"></span>
                                    <span class="h-1.5 w-8 rounded bg-white/40"></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="h-1.5 w-6 rounded bg-white/30"></span>
                                    <span class="h-1.5 w-6 rounded bg-white/30"></span>
                                    <span class="h-1.5 w-6 rounded bg-white/30"></span>
                                </div>
                            </div>
                            @endif

                            @if ($slug === 'classic_ecommerce')
                                {{-- Hero + "Shop now" --}}
                                <div class="relative flex flex-1 items-end rounded-md bg-gradient-to-br {{ $preview['hero'] }} px-2.5 pb-2 pt-3">
                                    <span class="absolute left-2.5 top-2 h-1.5 w-16 rounded bg-white/50"></span>
                                    <span class="absolute left-2.5 top-3.5 h-1.5 w-24 rounded bg-white/70"></span>
                                    <span class="rounded bg-white px-2 py-0.5 text-[8px] font-bold uppercase {{ $preview['trim'] }}">Shop now</span>
                                </div>
                                {{-- Product tiles --}}
                                <div class="grid grid-cols-4 gap-1.5">
                                    @foreach ([1, 2, 3, 4] as $tile)
                                        <div class="flex flex-col items-center gap-1 rounded-md bg-white p-1.5">
                                            <div class="w-full rounded-sm bg-zinc-200" style="height: 14px"></div>
                                            <div class="h-1 w-5 rounded bg-zinc-300"></div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($slug === 'modern_ecommerce')
                                {{-- Light, airy storefront: white nav with a search pill, a soft
                                     grey hero with a dark CTA, then a row of product tiles with
                                     a red price accent. --}}
                                <div class="flex items-center gap-2 rounded-md border border-zinc-200 bg-white px-2.5 py-1.5">
                                    <span class="size-2.5 rounded-sm bg-[#e63946]"></span>
                                    <span class="h-1.5 w-8 rounded bg-zinc-800"></span>
                                    <span class="mx-1 h-3 flex-1 rounded-full bg-zinc-100"></span>
                                    <span class="size-2.5 rounded-full bg-zinc-300"></span>
                                    <span class="size-2.5 rounded-full bg-zinc-300"></span>
                                </div>
                                <div class="relative flex flex-1 items-center rounded-md bg-gradient-to-br {{ $preview['hero'] }} px-3">
                                    <div class="space-y-1.5">
                                        <span class="block h-1.5 w-20 rounded bg-white/80"></span>
                                        <span class="block h-1.5 w-14 rounded bg-white/50"></span>
                                        <span class="mt-1 inline-block rounded-full {{ $preview['cta'] }} px-2 py-0.5 text-[7px] font-bold uppercase">Shop now</span>
                                    </div>
                                    <span class="absolute right-3 top-1/2 size-10 -translate-y-1/2 rounded-full bg-white/40"></span>
                                </div>
                                <div class="grid grid-cols-4 gap-1.5">
                                    @foreach ([1, 2, 3, 4] as $tile)
                                        <div class="rounded-md border border-zinc-200 bg-white p-1">
                                            <div class="w-full rounded-sm bg-zinc-100" style="height: 14px"></div>
                                            <div class="mt-1 h-1 w-6 rounded bg-[#e63946]/70"></div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($slug === 'news')
                                {{-- Newspaper front page: a serif masthead rule, a lead story
                                     beside two small ones, then a row of headline lines. --}}
                                <div class="flex flex-col items-center gap-1 rounded-md border-b-2 border-[#b91c1c] bg-white px-2.5 py-1.5">
                                    <span class="h-2 w-24 rounded-sm bg-zinc-800"></span>
                                    <span class="flex gap-2">
                                        @foreach (range(1, 4) as $navItem)
                                            <span class="h-1 w-6 rounded bg-zinc-300"></span>
                                        @endforeach
                                    </span>
                                </div>
                                <div class="grid flex-1 grid-cols-3 gap-1.5">
                                    <div class="col-span-2 flex flex-col gap-1">
                                        <div class="flex-1 rounded-sm bg-gradient-to-br {{ $preview['hero'] }}"></div>
                                        <span class="h-1.5 w-full rounded bg-zinc-800"></span>
                                        <span class="h-1.5 w-2/3 rounded bg-zinc-800"></span>
                                    </div>
                                    <div class="flex flex-col gap-1.5">
                                        @foreach ([1, 2] as $story)
                                            <div class="flex flex-1 flex-col gap-1">
                                                <div class="flex-1 rounded-sm bg-zinc-200"></div>
                                                <span class="h-1 w-full rounded bg-zinc-500"></span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-x-2 gap-y-1">
                                    @foreach (range(1, 4) as $line)
                                        <span class="h-1 rounded bg-zinc-300"></span>
                                    @endforeach
                                </div>
                            @elseif ($slug === 'portfolio')
                                {{-- Split portfolio hero: copy on the left, portrait on the right,
                                     with the stat strip peeking below it. --}}
                                <div class="flex flex-1 items-center gap-2 rounded-md border border-white/5 px-2.5 py-3">
                                    <div class="flex flex-1 flex-col items-start gap-1.5 text-left">
                                        <span class="rounded-full bg-indigo-500/15 px-2 py-0.5 font-mono text-[8px] font-semibold text-indigo-300 ring-1 ring-indigo-500/30">
                                            Available for work
                                        </span>
                                        <div class="h-1.5 w-16 rounded bg-zinc-600"></div>
                                        <div class="h-1.5 w-20 rounded bg-gradient-to-r {{ $preview['hero'] }}"></div>
                                        <div class="mt-0.5 flex gap-1">
                                            <span class="rounded-full {{ $preview['cta'] }} px-1.5 py-0.5 text-[7px] font-semibold">Projects</span>
                                            <span class="rounded-full border border-white/20 px-1.5 py-0.5 text-[7px] font-semibold text-zinc-300">CV</span>
                                        </div>
                                    </div>
                                    <span class="h-14 w-11 shrink-0 rounded-md border border-white/10 bg-gradient-to-br from-indigo-500/30 to-cyan-400/20"></span>
                                </div>
                                <div class="flex justify-between gap-1 rounded-md border border-white/5 px-2 py-1.5">
                                    @foreach (range(1, 4) as $stat)
                                        <span class="h-1 flex-1 rounded bg-zinc-700"></span>
                                    @endforeach
                                </div>
                            @elseif ($slug === 'split')
                                {{-- Two-column sign-in: form on the left, artwork on the right. --}}
                                <div class="-m-1 grid flex-1 grid-cols-2 gap-2">
                                    <div class="flex flex-col justify-center gap-1.5 px-4">
                                        <span class="h-2 w-12 rounded-sm bg-white"></span>
                                        <span class="mt-1 h-1.5 w-20 rounded bg-white/80"></span>
                                        <span class="h-1 w-24 rounded bg-slate-600"></span>
                                        <span class="mt-1 h-3.5 w-full rounded border border-slate-700 bg-[#0f172a]"></span>
                                        <span class="h-3.5 w-full rounded border border-slate-700 bg-[#0f172a]"></span>
                                        <span class="rounded {{ $preview['cta'] }} py-0.5 text-center text-[8px] font-bold">Sign in</span>
                                    </div>
                                    <div class="relative flex items-center justify-center rounded-md bg-gradient-to-br {{ $preview['hero'] }}">
                                        <span class="size-16 rounded-full border-4 border-[#ff7a00]"></span>
                                        <span class="absolute h-12 w-10 rotate-12 rounded-md bg-violet-600"></span>
                                        <span class="absolute bottom-6 right-6 h-3 w-10 rounded-full bg-[#ffb703]"></span>
                                    </div>
                                </div>
                            @elseif ($slug === 'company')
                                {{-- Corporate site: headline beside a picture, then service cards. --}}
                                <div class="flex flex-1 items-center gap-3 rounded-md bg-slate-50 px-3">
                                    <div class="flex flex-1 flex-col items-start gap-1.5">
                                        <span class="h-2 w-24 rounded-sm bg-slate-800"></span>
                                        <span class="h-2 w-16 rounded-sm {{ $preview['cta'] }}"></span>
                                        <span class="h-1 w-28 rounded bg-slate-300"></span>
                                        <span class="rounded {{ $preview['cta'] }} px-2 py-0.5 text-[7px] font-bold uppercase">Get a quote</span>
                                    </div>
                                    <span class="h-14 w-20 shrink-0 rounded-md bg-gradient-to-br {{ $preview['hero'] }}"></span>
                                </div>
                                <div class="grid grid-cols-3 gap-1.5">
                                    @foreach (range(1, 3) as $service)
                                        <div class="flex flex-col items-center gap-1 rounded-md border border-slate-200 p-1.5">
                                            <span class="size-3 rounded-full bg-[#2563eb]/25 ring-1 ring-[#2563eb]"></span>
                                            <span class="h-1 w-10 rounded bg-slate-700"></span>
                                            <span class="h-1 w-14 rounded bg-slate-200"></span>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($slug === 'video')
                                {{-- Video site: search bar, category chips, a grid of thumbnails. --}}
                                <div class="flex items-center gap-2 px-1">
                                    <span class="flex h-3 w-4 items-center justify-center rounded-sm {{ $preview['cta'] }} text-[6px]">&#9654;</span>
                                    <span class="h-1.5 w-8 rounded bg-zinc-800"></span>
                                    <span class="mx-4 h-3 flex-1 rounded-full border border-zinc-200"></span>
                                    <span class="size-3 rounded-full bg-zinc-300"></span>
                                </div>
                                <div class="flex gap-1 px-1">
                                    <span class="h-2.5 w-7 rounded bg-zinc-900"></span>
                                    @foreach (range(1, 5) as $chip)
                                        <span class="h-2.5 w-10 rounded bg-zinc-100"></span>
                                    @endforeach
                                </div>
                                <div class="grid flex-1 grid-cols-3 grid-rows-2 gap-1.5">
                                    @foreach (range(1, 6) as $video)
                                        <div class="flex min-h-0 flex-col gap-0.5">
                                            <div class="flex flex-1 items-center justify-center rounded bg-gradient-to-br {{ $preview['hero'] }} text-[7px] text-white">&#9654;</div>
                                            <span class="h-1 w-3/4 rounded bg-zinc-300"></span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                {{-- Auth-style landing card --}}
                                <div class="flex flex-1 flex-col items-center justify-center gap-2">
                                    <div class="w-3/4 rounded-md bg-white px-3 py-2.5 text-center shadow-sm">
                                        <div class="mx-auto flex items-center justify-center gap-1.5">
                                            <span class="size-3 rounded-sm bg-[#7cc242]"></span>
                                            <span class="h-1.5 w-12 rounded bg-slate-300"></span>
                                        </div>
                                        <div class="mt-2 space-y-1">
                                            <div class="h-1.5 w-full rounded bg-slate-200"></div>
                                            <div class="h-1.5 w-full rounded bg-slate-200"></div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded bg-[#1e7bc4] px-3 py-1 text-[8px] font-bold text-white">Admin Login</span>
                                        <span class="rounded bg-[#7cc242] px-3 py-1 text-[8px] font-bold text-white">Dealer Login</span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Hover cue. A "Select" pill fades in on cards that are not
                             picked, so the whole card reads as clickable instead of
                             looking like a static screenshot. No tick on the picked
                             card: the glow / ring and the Live / Selected badge
                             already say it. --}}
                        @if ($slug !== $activeTheme)
                            <button type="button"
                                x-on:click.prevent.stop="$wire.saveTheme('{{ $slug }}')"
                                wire:loading.attr="disabled" wire:target="saveTheme"
                                aria-label="Select {{ $label }} as the live theme"
                                class="absolute inset-0 flex cursor-pointer items-center justify-center bg-zinc-900/0 transition focus-visible:bg-zinc-900/25 group-hover:bg-zinc-900/25">
                                <span class="translate-y-1 rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-zinc-800 opacity-0 shadow transition group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:opacity-100">
                                    Select this theme
                                </span>
                            </button>
                        @endif
                    </div>

                    {{-- Footer. mt-auto pins it to the bottom of the card, so the
                         footers of the cards in a row sit on one line instead of
                         floating at whatever height their own content happened to
                         end — cards in the same grid row stretch to the tallest, and
                         without this the short ones leave a gap under the text. --}}
                    <div class="mt-auto flex items-center gap-3 px-3.5 py-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $label }}</p>
                                @if (filled($themeCards[$slug]['manifest']['version']))
                                    <span class="shrink-0 font-mono text-[10px] text-zinc-400">v{{ $themeCards[$slug]['manifest']['version'] }}</span>
                                @endif
                                @php
                                    $info = $themeCards[$slug]['manifest'];
                                    $tip = $info['description'];
                                @endphp
                                @if (filled($tip))
                                <flux:tooltip :content="$tip" class="shrink-0">
                                    <button type="button" x-on:click.prevent.stop aria-label="About {{ $label }}"
                                        class="flex size-5 items-center justify-center rounded-full text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200">
                                        <flux:icon.information-circle class="size-4" />
                                    </button>
                                </flux:tooltip>
                                @endif
                                @if (\App\Support\Themes::isDefault($slug))
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-zinc-100 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300"
                                        title="Ships with Codeware and cannot be deleted">
                                        <flux:icon.lock-closed class="size-2.5" /> Default
                                    </span>
                                @endif
                                @if ($slug === $activeTheme)
                                    <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        Live
                                    </span>
                                @elseif ($selected)
                                    <span class="shrink-0 rounded-full bg-primary/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-primary">
                                        Selected
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate font-mono text-[10px] text-zinc-400">
                                {{ $themeCards[$slug]['templates'] }} templates
                                @if ($themeCards[$slug]['shop'])
                                    · shop pages
                                @endif
                            </p>
                        </div>
                        @if (! $themeCards[$slug]['hasRoutes'])
                            {{-- On the card as well as in the panel below, because
                                 the radio right next to it is what picks the
                                 theme, and this is the last screen before the
                                 site stops resolving. The path is in the
                                 tooltip rather than a sentence, because where
                                 the file goes is the only thing the owner
                                 needs from it — and a theme created from here
                                 keeps it beside its own templates. --}}
                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400"
                                title="This theme ships no route file, so it has no pages of its own — put one at themes/{{ $slug }}/routes/web.php. Selecting it will 404 the whole site.">
                                <flux:icon.exclamation-triangle class="size-3.5" />
                            </span>
                        @endif
                    </div>

                    {{-- Per-card actions. There is no tick here on purpose: the live theme already
                         announces itself with the glowing border above, and a second
                         mark saying "selected" made the card say the same thing twice
                         while the thing worth knowing — which one is actually live —
                         was the one carrying the smaller badge.

                         The three dots sit inside the <label>, so every click has to
                         stop propagation or it would also toggle the radio and
                         change the site theme as a side effect of opening a menu.
                         Click-away closes it; Escape does too. --}}
                    <div class="absolute right-2 top-2" x-data="{ open: false }"
                        x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
                        <button type="button" x-on:click.prevent.stop="open = ! open"
                            aria-label="Actions for {{ $label }}" title="Theme actions"
                            class="flex size-6 items-center justify-center rounded-full bg-white/80 text-zinc-500 opacity-60 shadow-sm backdrop-blur transition group-hover:opacity-100 focus:opacity-100 hover:bg-white hover:text-zinc-800 dark:bg-zinc-900/80 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white"
                            :class="open && 'opacity-100'">
                            <flux:icon.ellipsis-horizontal class="size-4" />
                        </button>

                        <div x-show="open" x-cloak x-on:click.prevent.stop
                            class="absolute right-0 z-20 mt-1 w-56 overflow-hidden rounded-lg border border-zinc-200 bg-white py-1 shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
                            @php $blocked = \App\Support\Themes::undeletableBecause($slug); @endphp

                            @if ($slug === $activeTheme && auth()->user()?->can('access-admin-system'))
                                <a href="{{ route('admin.theme-settings.design', $slug) }}" target="_blank" rel="noopener" x-on:click.stop
                                    class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-primary transition hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                    <flux:icon.pencil-square class="size-4 shrink-0" />
                                    <span class="flex-1">Edit on site</span>
                                    <span class="text-[10px] text-zinc-400">opens the frontend</span>
                                </a>
                            @endif

                            <button type="button" wire:click="downloadTheme('{{ $slug }}')"
                                wire:loading.attr="disabled" wire:target="downloadTheme('{{ $slug }}')"
                                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 disabled:opacity-50 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                <flux:icon.arrow-down-tray class="size-4 shrink-0 text-zinc-400" />
                                <span class="flex-1">Download as zip</span>
                                <span wire:loading.remove wire:target="downloadTheme('{{ $slug }}')"
                                    class="font-mono text-[10px] text-zinc-400">.zip</span>
                                <span wire:loading wire:target="downloadTheme('{{ $slug }}')"
                                    class="text-[10px] text-zinc-400">Preparing…</span>
                            </button>

                            <button type="button" wire:click="resetTheme('{{ $slug }}')"
                                wire:confirm="Reset this theme to its default settings? Everything you saved in its Theme Settings and Page Settings is replaced."
                                wire:loading.attr="disabled" wire:target="resetTheme('{{ $slug }}')"
                                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 disabled:opacity-50 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                <flux:icon.arrow-path class="size-4 shrink-0 text-zinc-400" />
                                <span class="flex-1">Reset to default</span>
                            </button>
                            {{-- Delete, and the reason when there isn't one. Both come from
                                 Themes::undeletableBecause(), the same call deleteTheme()
                                 refuses on, so the menu cannot offer an action the server
                                 would only reject. A bundled theme, the live theme and
                                 the last one installed are all kept. --}}
                            <div class="my-1 border-t border-zinc-100 dark:border-zinc-800"></div>

                            @if ($blocked)
                                <span class="block px-3 py-2 text-[11px] leading-relaxed text-zinc-500 dark:text-zinc-400"
                                    title="{{ $blocked }}">
                                    <span class="font-medium text-zinc-600 dark:text-zinc-300">Delete theme</span> — {{ $blocked }}
                                </span>
                            @else
                                <button type="button" wire:click="confirmDelete('{{ $slug }}')"
                                    class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                                    <flux:icon.trash class="size-4 shrink-0" />
                                    <span class="flex-1">Delete theme</span>
                                    <span class="text-[10px] text-zinc-400">and its files</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </label>
            @endforeach
        </div>
    </x-admin-section-card>

    {{-- ── Delete Theme modal ────────────────────────────────────────────────
         A modal rather than the one-line wire:confirm the Plugins screen uses,
         because deleting a theme folder takes things with it that a single
         sentence does not mention: its settings (they live in its theme.json),
         its templates, and the migrations it already ran — and none of that comes
         back from a trash folder that does not exist. --}}
    @if ($showDeleteModal && $themeToDelete)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-md rounded-xl border border-zinc-200 bg-white p-5 shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-start gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $deleteBlockedBy ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400' : 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400' }}">
                        <flux:icon.{{ $deleteBlockedBy ? 'exclamation-triangle' : 'trash' }} class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                            {{ $deleteBlockedBy ? 'This theme cannot be deleted' : 'Delete this theme?' }}
                        </h3>

                        @if ($deleteBlockedBy)
                            <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">{{ $deleteBlockedBy }}</p>
                        @else
                            <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                                <strong class="font-semibold">{{ \App\Support\Themes::manifest($themeToDelete)['name'] }}</strong>
                                and every file in <code class="rounded bg-zinc-100 px-1 py-0.5 font-mono text-[11px] dark:bg-zinc-800">themes/{{ $themeToDelete }}/</code>
                                will be removed. That includes:
                            </p>
                            <ul class="mt-2 list-inside list-disc space-y-1 text-xs leading-relaxed text-zinc-600 dark:text-zinc-300">
                                <li>its templates, controllers, database files and <code class="font-mono text-[10px]">public/</code> assets</li>
                                <li>its <code class="font-mono text-[10px]">routes/web.php</code>, so it stops being a site</li>
                                <li>its settings — they are stored in its own <code class="font-mono text-[10px]">{{ \App\Support\ThemeSettings::FILE }}</code>, which goes with the folder</li>
                            </ul>
                            <p class="mt-2 rounded-lg bg-amber-50 p-2.5 text-xs leading-relaxed text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                                Any database migrations it already ran stay applied. Download it first if you might want it back.
                            </p>
                        @endif
                    </div>
                </div>

                @error('themeToDelete')
                    <p class="mt-3 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <div class="mt-5 flex justify-end gap-2">
                    <flux:button variant="ghost" size="sm" wire:click="closeDeleteModal">
                        {{ $deleteBlockedBy ? 'Close' : 'Cancel' }}
                    </flux:button>

                    @unless ($deleteBlockedBy)
                        <flux:button variant="danger" size="sm" wire:click="deleteTheme" wire:loading.attr="disabled">
                            <span wire:loading.remove>Delete theme</span>
                            <span wire:loading>Deleting…</span>
                        </flux:button>
                    @endunless
                </div>
            </div>
        </div>
    @endif

    {{-- ── Live Chat and Popup ─────────────────────────────────────────────
         Neither is a theme setting: no key starts with a theme slug, neither is
         declared by a theme's settings.blade.php, and neither lands in a
         theme.json. They are two independent site-wide features, so each is its
         own section instead of sharing a parent card. --}}

    {{-- ── Live Chat Widget ───────────────────────────────────────────────
         Collapsed on open, like Popup: the colour picker and its mockup are a
         niche setting, and this page already carries the theme picker, the
         selected theme's own sections, then Popup. An always-open chat block in
         the middle of that pushes the theme's settings below the fold for
         anyone who came here to edit the theme.

         The enable switch stays in the header, so whether chat is on is still
         readable without expanding anything — this folds the controls, not the
         state. The card component puts @click.stop on the actions slot, so
         flipping that switch does not also fold the card it sits in. --}}
    <x-admin-section-card plain header-border="border-zinc-100" icon="chat-bubble-left-right" title="Live Chat Widget"
        description="The support chat bubble on the public site. Visitors verify with an email code before chatting."
        collapsible :collapsed="true">

        <x-slot:actions>
            <flux:switch wire:model.live="settings.chat_widget_enabled" aria-label="Enable Live Chat" title="Enable Live Chat" />
        </x-slot:actions>

        <div x-data="{
                fallback: '#1e7bc4',
                presets: ['#1e7bc4', '#042b49', '#0f766e', '#16a34a', '#7c3aed', '#db2777', '#ea580c', '#18181b'],
                get color() { return $wire.settings.chat_widget_color || '' },
                get valid() { return /^#[0-9a-fA-F]{6}$/.test(this.color) },
                get preview() { return this.valid ? this.color : this.fallback },
                pick(hex) { $wire.set('settings.chat_widget_color', hex) },
            }"
            class="grid grid-cols-1 gap-6 transition-opacity lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]"
            :class="! $wire.settings.chat_widget_enabled && 'opacity-60'">

            {{-- Controls --}}
            <div class="space-y-5">
                <flux:field>
                    <flux:label>Welcome Message</flux:label>
                    <flux:description>Sent automatically as the first reply when a visitor sends their first message. Leave blank for no automatic reply.</flux:description>
                    <flux:textarea wire:model.live.blur="settings.chat_welcome_message" rows="3" maxlength="500"
                        placeholder="Hi! Thanks for reaching out. A member of our team will reply shortly." />
                </flux:field>

                <flux:field>
                    <div class="flex items-center justify-between gap-2">
                        <flux:label>Widget Color</flux:label>
                        <span x-show="! color"
                            class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-500 dark:bg-zinc-700 dark:text-zinc-300">
                            <flux:icon.link class="size-3" /> Follows site primary
                        </span>
                        <span x-show="color" x-cloak
                            class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary">
                            <flux:icon.swatch class="size-3" /> Custom
                        </span>
                    </div>
                    <flux:description>Used for the chat bubble, header, buttons and visitor messages. Leave blank to follow the site's primary color.</flux:description>

                    <div class="flex items-center gap-2">
                        <label class="relative size-10 shrink-0 cursor-pointer overflow-hidden rounded-lg shadow-xs ring-1 ring-black/10 ring-inset transition hover:scale-105"
                            :style="'background-color: ' + preview" title="Open color picker">
                            <input type="color" class="absolute inset-0 size-full cursor-pointer opacity-0"
                                :value="preview"
                                x-on:input="$wire.settings.chat_widget_color = $event.target.value"
                                x-on:change="pick($event.target.value)"
                                aria-label="Pick widget color" />
                            <flux:icon.eye-dropper class="pointer-events-none absolute right-0.5 bottom-0.5 size-3 text-white/80 drop-shadow" />
                        </label>
                        <flux:input wire:model.live.blur="settings.chat_widget_color" placeholder="Site primary color" class="flex-1 font-mono uppercase" />
                        <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" x-show="color" x-cloak
                            x-on:click="pick('')" title="Reset to site primary color" />
                    </div>
                    <flux:error name="settings.chat_widget_color" />
                </flux:field>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-400">Quick picks</p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="hex in presets" :key="hex">
                            <button type="button" x-on:click="pick(hex)" :title="hex"
                                class="relative flex size-8 cursor-pointer items-center justify-center rounded-full ring-1 ring-black/10 ring-inset transition hover:scale-110 focus:outline-none"
                                :class="color.toLowerCase() === hex && 'ring-2 ring-offset-2 ring-zinc-400 dark:ring-offset-zinc-900'"
                                :style="'background-color: ' + hex">
                                <flux:icon.check x-show="color.toLowerCase() === hex" class="size-4 text-white" />
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 rounded-lg border border-zinc-100 bg-zinc-50 p-3 text-xs leading-relaxed text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-400">
                    <flux:icon.shield-check class="mt-px size-4 shrink-0 text-emerald-500" />
                    <span>Visitors confirm their email with a one-time code before a conversation starts — this keeps spam out of your inbox.</span>
                </div>
            </div>

            {{-- Live preview --}}
            <div class="relative overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900/50"
                :style="'--preview: ' + preview">
                {{-- fake browser bar --}}
                <div class="flex items-center gap-1.5 border-b border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800">
                    <span class="size-2 rounded-full bg-red-400"></span>
                    <span class="size-2 rounded-full bg-amber-400"></span>
                    <span class="size-2 rounded-full bg-emerald-400"></span>
                    <span class="ml-3 h-4 flex-1 rounded bg-zinc-100 dark:bg-zinc-700"></span>
                    <span class="ml-2 text-[10px] font-semibold uppercase tracking-wide text-zinc-400">Preview</span>
                </div>

                <div class="relative h-72 bg-[radial-gradient(circle,rgb(0_0_0/0.06)_1px,transparent_1px)] bg-size-[14px_14px] p-4 dark:bg-[radial-gradient(circle,rgb(255_255_255/0.06)_1px,transparent_1px)]">
                    {{-- page skeleton --}}
                    <div class="space-y-2 opacity-70">
                        <div class="h-3 w-1/3 rounded bg-zinc-200 dark:bg-zinc-700"></div>
                        <div class="h-2 w-2/3 rounded bg-zinc-200 dark:bg-zinc-700"></div>
                        <div class="h-2 w-1/2 rounded bg-zinc-200 dark:bg-zinc-700"></div>
                    </div>

                    {{-- chat window --}}
                    <div class="absolute right-4 bottom-20 w-60 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-xl dark:border-zinc-700 dark:bg-zinc-800">
                        <div class="flex items-center gap-2.5 px-3.5 py-3 text-white" style="background-color: var(--preview)">
                            <span class="relative flex size-8 items-center justify-center rounded-full bg-white/20">
                                <flux:icon.chat-bubble-left-right class="size-4" />
                                <span class="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full bg-emerald-400 ring-2 ring-white/80"></span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold leading-tight">Chat with us</p>
                                <p class="truncate text-[10px] text-white/80">We're online — ask us anything.</p>
                            </div>
                            <flux:icon.x-mark class="size-3.5 text-white/70" />
                        </div>
                        <div class="space-y-2 p-3">
                            <div class="w-fit max-w-[80%] rounded-2xl rounded-bl-sm bg-zinc-100 px-3 py-1.5 text-[11px] text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">Hi! How can we help?</div>
                            <div class="ml-auto w-fit max-w-[80%] rounded-2xl rounded-br-sm px-3 py-1.5 text-[11px] text-white" style="background-color: var(--preview)">I have a question</div>
                        </div>
                        <div class="flex items-center gap-2 border-t border-zinc-100 px-3 py-2 dark:border-zinc-700">
                            <span class="h-6 flex-1 rounded-full bg-zinc-100 px-2.5 text-[10px] leading-6 text-zinc-400 dark:bg-zinc-700">Type a message…</span>
                            <span class="flex size-6 items-center justify-center rounded-full text-white" style="background-color: var(--preview)">
                                <flux:icon.paper-airplane class="size-3" />
                            </span>
                        </div>
                    </div>

                    {{-- launcher bubble --}}
                    <div class="absolute right-4 bottom-4 flex size-12 items-center justify-center rounded-full text-white shadow-lg ring-4 ring-white dark:ring-zinc-900"
                        style="background-color: var(--preview)">
                        <flux:icon.chat-bubble-oval-left class="size-5" />
                    </div>
                </div>
            </div>
        </div>
    </x-admin-section-card>

    {{-- ── Chat Buttons (WhatsApp, Messenger, Telegram, …) ─────────────────────
         Site-wide like Live Chat and Popup: no theme slug in any key, nothing
         in theme.json. Each field saves itself on blur (see updatedSettings()),
         and the storefront builds the links from the stored number/username
         (App\Support\ContactButtons), so nothing typed here is ever used as a URL. --}}
    <x-admin-section-card plain header-border="border-zinc-100" icon="phone" title="Chat Buttons"
        description="Floating WhatsApp, Messenger, Telegram, Viber, call and email buttons on the public site. Fill in only the ones you use."
        collapsible :collapsed="true">

        <x-slot:actions>
            <flux:switch wire:model.live="settings.contact_buttons_enabled" aria-label="Show chat buttons" title="Show chat buttons" />
        </x-slot:actions>

        <div class="grid grid-cols-1 gap-6 transition-opacity lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]"
            :class="! $wire.settings.contact_buttons_enabled && 'opacity-60'">

            {{-- Channels --}}
            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach (\App\Support\ContactButtons::CHANNELS as $id => $channel)
                        <flux:field wire:key="contact-channel-{{ $id }}">
                            <div class="flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full text-white" style="background-color: {{ $channel['color'] }}">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $channel['icon'] }}" /></svg>
                                </span>
                                <flux:label>{{ $channel['label'] }}</flux:label>
                            </div>
                            <flux:input wire:model.live.blur="settings.{{ $channel['key'] }}" placeholder="{{ $channel['placeholder'] }}" />
                            <flux:description>{{ $channel['hint'] }}</flux:description>
                            <flux:error name="settings.{{ $channel['key'] }}" />
                        </flux:field>
                    @endforeach
                </div>

                <flux:field>
                    <flux:label>WhatsApp greeting <span class="font-normal text-zinc-400">(optional)</span></flux:label>
                    <flux:input wire:model.live.blur="settings.contact_whatsapp_message" maxlength="200" placeholder="Hello! I'd like to know more about…" />
                    <flux:description>Pre-filled in the visitor's message box when they tap the WhatsApp button.</flux:description>
                    <flux:error name="settings.contact_whatsapp_message" />
                </flux:field>
            </div>

            {{-- Position + live preview --}}
            <div class="space-y-4">
                <div x-data="{ get side() { return $wire.settings.contact_buttons_position || 'right' } }">
                    <flux:label class="mb-2">Position</flux:label>
                    <div class="inline-flex w-full rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900">
                        <template x-for="o in [['left', 'Left'], ['right', 'Right']]" :key="o[0]">
                            <button type="button" x-on:click="$wire.set('settings.contact_buttons_position', o[0])"
                                class="flex-1 rounded-md px-3 py-1.5 text-xs font-medium transition"
                                :class="side === o[0] ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200'"
                                x-text="o[1]"></button>
                        </template>
                    </div>
                    <p class="mt-1.5 text-[11px] text-zinc-400">On the right they sit just above the live-chat bubble.</p>

                    {{-- Preview --}}
                    <div class="relative mt-4 h-72 overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900/50">
                        <div class="flex items-center gap-1.5 border-b border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800">
                            <span class="size-2 rounded-full bg-red-400"></span><span class="size-2 rounded-full bg-amber-400"></span><span class="size-2 rounded-full bg-emerald-400"></span>
                            <span class="ml-auto text-[10px] font-semibold uppercase tracking-wide text-zinc-400">Preview</span>
                        </div>
                        <div class="space-y-2 p-4 opacity-70">
                            <div class="h-3 w-1/3 rounded bg-zinc-200 dark:bg-zinc-700"></div>
                            <div class="h-2 w-2/3 rounded bg-zinc-200 dark:bg-zinc-700"></div>
                            <div class="h-2 w-1/2 rounded bg-zinc-200 dark:bg-zinc-700"></div>
                        </div>
                        <div class="absolute bottom-4 flex flex-col gap-2" :class="side === 'left' ? 'left-4' : 'right-4'">
                            @foreach (\App\Support\ContactButtons::CHANNELS as $id => $channel)
                                <span x-show="($wire.settings['{{ $channel['key'] }}'] || '').length > 0" x-cloak
                                    class="flex size-9 items-center justify-center rounded-full text-white shadow-md" style="background-color: {{ $channel['color'] }}">
                                    <svg class="size-4.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $channel['icon'] }}" /></svg>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-admin-section-card>

    {{-- ── Popup (announcement) ────────────────────────────────────────────── --}}
    <x-admin-section-card plain header-border="border-zinc-100" icon="megaphone" title="Popup"
        description="A one-time announcement popup for visitors: it appears on their first visit and, once closed, never bothers them again."
        collapsible :collapsed="true">

        <x-slot:actions>
            <flux:switch wire:model.live="settings.popup_enabled" aria-label="Show Announcement Popup" title="Show Announcement Popup" />
        </x-slot:actions>

        <div class="space-y-7">

            <div>
                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-zinc-400">Content</p>
                <div class="grid grid-cols-1 gap-5">
                    <x-media-picker model="settings.popup_image" label="Background Image" size-hint="Recommended 800 × 600" preview dropzone drop-height="h-44"
                        only-images mimes="jpg,jpeg,png,gif,webp,avif" :max-size-mb="4" placeholder="Choose from the library" />
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <flux:label>Title</flux:label>
                            <flux:input wire:model.live.blur="settings.popup_title" placeholder="e.g. Welcome to our store" />
                        </div>
                        <div class="sm:col-span-2">
                            <flux:label>Description</flux:label>
                            <flux:textarea wire:model.live.blur="settings.popup_description" class="h-24 resize-none"
                                placeholder="e.g. Get 10% off your first order with code WELCOME10" />
                        </div>
                        <div>
                            <flux:label>Button Label</flux:label>
                            <flux:input wire:model.live.blur="settings.popup_button_label" placeholder="e.g. Shop Now" />
                        </div>
                        <div>
                            <flux:label>Button Link</flux:label>
                            <flux:input wire:model.live.blur="settings.popup_button_url" placeholder="e.g. /shop or https://..." />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-admin-section-card>


    {{-- ── Install Theme modal ─────────────────────────────────────────────── --}}
    @if ($showInstallModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl border border-zinc-200 bg-white shadow-xl dark:border-zinc-700 dark:bg-zinc-800"
                @click.away="$wire.closeInstallModal()">

                <div class="flex items-center justify-between border-b border-zinc-100 px-6 py-4 dark:border-zinc-700">
                    <h3 class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Install Theme</h3>
                    <button wire:click="closeInstallModal"
                        class="rounded p-1 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-600 dark:hover:bg-zinc-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="grid gap-5 p-6">
                    <a href="{{ asset('docs/theme-builder-guide.pdf') }}" target="_blank"
                        class="flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 transition-colors hover:border-emerald-300 hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:hover:border-emerald-500/50">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                            <flux:icon.document-text class="size-5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-zinc-800 dark:text-zinc-100">Theme Builder Guide</span>
                            <span class="block text-xs text-zinc-500 dark:text-zinc-400">How to structure, package and install a theme — open the PDF in a new tab</span>
                        </span>
                        <flux:icon.arrow-top-right-on-square class="ml-auto size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    </a>

                    <div class="flex flex-col items-center gap-3 rounded-lg border border-dashed border-zinc-300 bg-zinc-50/60 p-5 text-center dark:border-zinc-600 dark:bg-zinc-800/30">
                        <input type="file" wire:model="themeZip" accept=".zip" class="hidden" id="theme-zip-input">
                        @if ($themeZip)
                            <p class="max-w-full truncate text-xs font-medium text-zinc-600 dark:text-zinc-300">{{ $themeZip->getClientOriginalName() }}</p>
                        @else
                            <p class="text-xs text-zinc-400 dark:text-zinc-500">Choose a .zip file to upload</p>
                        @endif
                        <flux:button variant="outline" size="sm"
                            onclick="document.getElementById('theme-zip-input').click()">
                            Choose File
                        </flux:button>
                    </div>

                    @error('themeZip')
                        <p class="text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <div class="mt-3">
                        <flux:input type="password" wire:model="installPassword" label="Confirm your password" autocomplete="current-password" />
                    </div>

                </div>

                <div class="flex items-center justify-end gap-2 border-t border-zinc-100 bg-zinc-50/60 px-6 py-4 dark:border-zinc-700 dark:bg-zinc-800/40">
                    <flux:button variant="ghost" size="sm" wire:click="closeInstallModal">Cancel</flux:button>
                    <flux:button variant="primary" size="sm" wire:click="installTheme" wire:loading.attr="disabled">
                        <span wire:loading.remove>Install Theme</span>
                        <span wire:loading>Installing…</span>
                    </flux:button>
                </div>
            </div>
        </div>
    @endif


    {{-- ── New Theme modal ───────────────────────────────────────────────────
         Writes a starter folder rather than a file, so this says what lands on
         disk instead of where to put it: the folder is the deliverable, and the
         screen says "you can open it and edit it" rather than a path the owner
         then has to go and find. --}}
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl border border-zinc-200 bg-white shadow-xl dark:border-zinc-700 dark:bg-zinc-800"
                @click.away="$wire.closeCreateModal()">

                <div class="flex items-center justify-between border-b border-zinc-100 px-6 py-4 dark:border-zinc-700">
                    <h3 class="text-sm font-medium text-zinc-900 dark:text-zinc-100">New Theme</h3>
                    <button wire:click="closeCreateModal"
                        class="rounded p-1 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-600 dark:hover:bg-zinc-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="grid gap-5 p-6">
                    <flux:field>
                        <flux:label>Name<x-field-hint text="What the theme is called in the admin." /></flux:label>
                        <flux:input wire:model="newName" placeholder="e.g. Aurora" />
                        @error('newName')
                            <flux:error name="newName" />
                        @enderror
                    </flux:field>

                    <flux:field>
                        <flux:label>Slug<x-field-hint text="The folder name. Edit it before creating — it cannot be changed later without renaming the folder." /></flux:label>
                        <flux:input wire:model.live.debounce.400ms="newSlug" class="font-mono"
                            x-on:input="$wire.set('slugEdited', true)" placeholder="aurora" />
                        @error('newSlug')
                            <flux:error name="newSlug" />
                        @enderror
                    </flux:field>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>Version</flux:label>
                            <flux:input wire:model="newVersion" placeholder="1.0.0" />
                            @error('newVersion')
                                <flux:error name="newVersion" />
                            @enderror
                        </flux:field>

                        <flux:field>
                            <flux:label>Author<x-field-hint text="Optional." /></flux:label>
                            <flux:input wire:model="newAuthor" placeholder="{{ config('app.name') }}" />
                            @error('newAuthor')
                                <flux:error name="newAuthor" />
                            @enderror
                        </flux:field>
                    </div>

                    <flux:field>
                        <flux:label>Description<x-field-hint text="Optional. One line, shown on the theme card." /></flux:label>
                        <flux:textarea wire:model="newDescription" class="h-20"
                            placeholder="A single-column storefront with a dark hero." />
                        @error('newDescription')
                            <flux:error name="newDescription" />
                        @enderror
                    </flux:field>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-zinc-100 bg-zinc-50/60 px-6 py-4 dark:border-zinc-700 dark:bg-zinc-800/40">
                    <flux:button variant="ghost" size="sm" wire:click="closeCreateModal">Cancel</flux:button>
                    <flux:button variant="primary" size="sm" wire:click="createTheme" wire:loading.attr="disabled">
                        <span wire:loading.remove>Create Theme</span>
                        <span wire:loading>Creating…</span>
                    </flux:button>
                </div>
            </div>
        </div>
    @endif


    <livewire:admin.media-library.picker-modal key="theme-settings-picker-modal" />
</div>
