{{--
    Home page — experience and credentials.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Experience & credentials --}}

        <section id="experience" class="border-t border-(--pf-border) px-6 py-16 sm:py-20">
            {{-- The #education anchor sits outside the guard below, so the nav item
                 and any deep link still land on this section even when every list
                 in it is empty. It is zero-height, and carries the scroll-margin,
                 so it is invisible and costs nothing. --}}
            <span id="education" class="block scroll-mt-28" aria-hidden="true"></span>
            <div class="mx-auto max-w-6xl">
                {{-- Three independent lists share this section, so the section
                     shows if *any* of them has content, and each column is guarded
                     on its own. Credentials alone (a degree, a certificate) with no
                     job title is still worth printing. --}}
                @if ($experience->isNotEmpty() || $education->isNotEmpty() || $certifications->isNotEmpty())
                    <div data-pf-reveal class="max-w-2xl">
                        <span class="pf-eyebrow pf-mono"{!! $edit('theme_portfolio_section_experience_eyebrow') !!}>{{ $copy['experience']['eyebrow'] }}</span>
                        <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl"{!! $edit('theme_portfolio_section_experience_title') !!}>{{ $copy['experience']['title'] }}</h2>
                        <p class="mt-4 text-(--pf-text-muted)"{!! $edit('theme_portfolio_section_experience_subtitle') !!}>{{ $copy['experience']['subtitle'] }}</p>
                    </div>

                    <div class="mt-10 grid gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:gap-12">
                        {{-- Roles, as a timeline rather than a stack of identical
                             cards: the rail is what turns a list of dates into a
                             career. --}}
                        @if ($experience->isNotEmpty())
                            <div data-pf-reveal>
                        <h3 class="pf-mono mb-7 text-[11px] font-semibold tracking-wider text-(--pf-text-muted) uppercase">Work experience</h3>

                        <div class="pf-timeline"{!! $editList('theme_portfolio_experiences', 'role', [$fT('role', 'Role'), $fT('company', 'Company'), $fT('period', 'Period'), $fT('description', 'Description', 'textarea')], 12, ['role' => 'New role', 'company' => 'Company name', 'period' => '2024 — Present', 'description' => 'What you owned, and what it changed.']) !!}>
                        @foreach ($experience as $index => $item)
                            <div class="pf-timeline-item {{ $index < $experience->count() - 1 ? 'pb-9' : '' }}"{!! $editRow($item['_i']) !!}>
                                <span class="pf-timeline-dot" aria-hidden="true"></span>

                                <div class="pf-card pf-card-hover rounded-xl p-5">
                                    <div class="flex flex-col gap-1.5 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
                                        <h4 class="pf-heading font-semibold">
                                            <span{!! $edit('theme_portfolio_experiences', $item['_i'], 'role') !!}>{{ $item['role'] }}</span>
                                            @if (filled($item['company']))
                                                <span class="font-normal text-(--pf-text-muted)">@ <span{!! $edit('theme_portfolio_experiences', $item['_i'], 'company') !!}>{{ $item['company'] }}</span></span>
                                            @endif
                                        </h4>
                                        @if (filled($item['period']))
                                            <span class="pf-mono shrink-0 text-[11px] text-(--pf-text-muted)"{!! $edit('theme_portfolio_experiences', $item['_i'], 'period') !!}>{{ $item['period'] }}</span>
                                        @endif
                                    </div>

                                    @if (filled($item['description']))
                                        <p class="mt-2.5 text-sm leading-relaxed text-(--pf-text-muted)"{!! $edit('theme_portfolio_experiences', $item['_i'], 'description') !!}>{{ $item['description'] }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                        </div>
                            </div>
                        @endif


                    {{-- Education and certifications, stacked. The anchor is
                         unconditional so a deep link to #education and the
                         scroll-margin below always land somewhere, but each
                         visible block is dropped whole when empty: a heading
                         over nothing advertises a gap in the portfolio. --}}
                    <div class="space-y-12">
                        @if ($education->isNotEmpty())
                            <div data-pf-reveal>
                                <h3 class="pf-mono mb-6 text-[11px] font-semibold tracking-wider text-(--pf-text-muted) uppercase">Education</h3>
                                <div class="space-y-3"{!! $editList('theme_portfolio_education', 'qualification', [$fT('title', 'Degree / Qualification'), $fT('period', 'Period'), $fT('description', 'Institution')], 8, ['title' => 'Degree / Qualification', 'period' => '2020 — 2024', 'description' => 'Institution name']) !!}>
                                    @foreach ($education as $item)
                                        <div class="pf-card rounded-xl p-5"{!! $editRow($item['_i']) !!}>
                                            <div class="flex items-start justify-between gap-4">
                                                <h4 class="pf-heading text-sm font-semibold"{!! $edit('theme_portfolio_education', $item['_i'], 'title') !!}>{{ $item['degree'] }}</h4>
                                                @if ($item['period'])
                                                    <span class="pf-mono shrink-0 text-[10px] text-(--pf-text-muted)"{!! $edit('theme_portfolio_education', $item['_i'], 'period') !!}>{{ $item['period'] }}</span>
                                                @endif
                                            </div>
                                            @if ($item['school'])
                                                <p class="mt-1.5 text-sm text-(--pf-text-muted)"{!! $edit('theme_portfolio_education', $item['_i'], 'description') !!}>{{ $item['school'] }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($certifications->isNotEmpty())
                            <div data-pf-reveal>
                                <h3 class="pf-mono mb-6 text-[11px] font-semibold tracking-wider text-(--pf-text-muted) uppercase">Certifications</h3>
                                <div class="space-y-3"{!! $editList('theme_portfolio_certifications', 'certification', [$fT('title', 'Certification'), $fT('period', 'Year'), $fT('description', 'Issuer')], 12, ['title' => 'Certification name', 'period' => '2024', 'description' => 'Issuer']) !!}>
                                    @foreach ($certifications as $item)
                                        <div class="pf-card rounded-xl p-5"{!! $editRow($item['_i']) !!}>
                                            <div class="flex items-start justify-between gap-4">
                                                <h4 class="pf-heading text-sm font-semibold"{!! $edit('theme_portfolio_certifications', $item['_i'], 'title') !!}>{{ $item['title'] }}</h4>
                                                @if ($item['date'])
                                                    <span class="pf-mono shrink-0 text-[10px] text-(--pf-text-muted)"{!! $edit('theme_portfolio_certifications', $item['_i'], 'period') !!}>{{ $item['date'] }}</span>
                                                @endif
                                            </div>
                                            @if ($item['issuer'])
                                                <p class="mt-1.5 text-sm text-(--pf-text-muted)"{!! $edit('theme_portfolio_certifications', $item['_i'], 'description') !!}>{{ $item['issuer'] }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                    </div>{{-- /grid --}}
                @endif
            </div>
        </section>
