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
                </div>

                {{-- One column until there is something to put side by side, and
                     nothing at all until there is something to put in either --
                     a heading with an empty card under it is worse than the
                     section being short. The #contact anchor itself always
                     exists, because the nav and the hero's "Contact Me" button
                     both point at it. --}}
                @if ($contactBlock || $hasContactDetails)
                    {{-- Details on the left, the form on the right; no boxes, the
                         type and a few ruled lines carry it. --}}
                    <div @class([
                        'mt-10 grid gap-12',
                        'pf-contact-split' => $contactBlock && $hasContactDetails,
                    ])>
                        @if ($hasContactDetails)
                            <div data-pf-reveal class="pf-contact-info">
                                @if ($contactEmail)
                                    <p class="pf-contact-label">{{ __('Email') }}</p>
                                    <a href="mailto:{{ $contactEmail }}" class="pf-contact-email">{{ $contactEmail }}</a>
                                @endif

                                @if ($socials->isNotEmpty())
                                    <p class="pf-contact-label">{{ __('Elsewhere') }}</p>
                                    @include('theme-portfolio::partials._social-links', ['variant' => 'row'])
                                @endif
                            </div>
                        @endif

                        @if ($contactBlock)
                            <div data-pf-reveal class="pf-contact-form" style="--pf-reveal-delay: 90ms">
                                @livewire($contactBlock, ['emailOrPhone' => true])
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </section>
