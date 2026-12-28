{{--
    Home page — contact.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Contact --}}
        <section id="contact" class="border-t border-(--pf-border) px-6 py-16 sm:py-20">
            <div class="mx-auto max-w-6xl">
                <div data-pf-reveal class="max-w-2xl">
                    <span class="pf-eyebrow pf-mono"{!! $edit('theme_portfolio_section_contact_eyebrow') !!}>{{ $copy['contact']['eyebrow'] }}</span>
                    <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl"{!! $edit('theme_portfolio_section_contact_title') !!}>{{ $copy['contact']['title'] }}</h2>
                    <p class="mt-4 text-(--pf-text-muted)"{!! $edit('theme_portfolio_section_contact_subtitle') !!}>{{ $copy['contact']['subtitle'] }}</p>
                </div>

                {{-- One column until there is something to put side by side, and
                     nothing at all until there is something to put in either --
                     a heading with an empty card under it is worse than the
                     section being short. The #contact anchor itself always
                     exists, because the nav and the hero's "Contact Me" button
                     both point at it. --}}
                @if ($contactBlock || $hasContactDetails)
                    <div @class([
                        'mt-10 grid gap-6',
                        'lg:grid-cols-2' => $contactBlock && $hasContactDetails,
                    ])>
                        @if ($contactBlock)
                            <div data-pf-reveal class="pf-card pf-contact-form rounded-2xl p-6 sm:p-8">
                                @livewire($contactBlock, ['emailOrPhone' => true])
                            </div>
                        @endif

                        @if ($hasContactDetails)
                            <div data-pf-reveal class="space-y-5" style="--pf-reveal-delay: 90ms">
                                @if ($hasContactInfo)
                                    <div class="pf-card rounded-2xl p-6">
                                        <h3 class="pf-heading mb-5 text-sm font-semibold">Contact information</h3>

                                        <div class="space-y-4">
                                            @if ($contactEmail)
                                                <div class="flex items-center gap-3.5">
                                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-(--pf-bg-inset) text-(--pf-primary)" aria-hidden="true">
                                                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <rect x="3" y="5" width="18" height="14" rx="2" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 7 9 6 9-6" />
                                                        </svg>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <p class="pf-mono text-[10px] tracking-wider text-(--pf-text-muted) uppercase">Email</p>
                                                        <a href="mailto:{{ $contactEmail }}" class="pf-heading block truncate text-sm font-semibold hover:text-(--pf-primary)">{{ $contactEmail }}</a>
                                                    </div>
                                                </div>
                                            @endif

                                            @if ($contactAddress || $profile['location'])
                                                <div class="flex items-center gap-3.5">
                                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-(--pf-bg-inset) text-(--pf-primary)" aria-hidden="true">
                                                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.1-7-11a7 7 0 0 1 14 0c0 4.9-7 11-7 11z" />
                                                            <circle cx="12" cy="10" r="2.5" />
                                                        </svg>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <p class="pf-mono text-[10px] tracking-wider text-(--pf-text-muted) uppercase">Location</p>
                                                        <p class="pf-heading truncate text-sm font-semibold">{{ $contactAddress ?: $profile['location'] }}</p>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>

                                        @if ($profile['availability'])
                                            <div class="mt-6 flex items-center gap-2.5 rounded-lg px-4 py-3"
                                                style="background-color: color-mix(in srgb, var(--pf-primary) 10%, transparent)">
                                                <span class="pf-pulse-dot h-1.5 w-1.5 rounded-full"></span>
                                                <span class="pf-mono text-[11px] font-medium text-(--pf-primary)">{{ $profile['availability'] }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                @if ($socials->isNotEmpty())
                                    {{-- Its own card rather than more rows inside the
                                         "Contact information" card above: the social
                                         links are somewhere else entirely (GitHub, Dribbble,
                                         LinkedIn), and folding them in under an email address
                                         reads as though they were contact details too. --}}
                                    <div class="pf-card rounded-2xl p-6">
                                        <h3 class="pf-heading mb-1 text-sm font-semibold">Connect With Me</h3>
                                        <p class="pf-mono mb-5 text-[10px] text-(--pf-text-muted)">Elsewhere on the web</p>
                                        @include('theme-portfolio::partials._social-links', ['variant' => 'tiles'])
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </section>
