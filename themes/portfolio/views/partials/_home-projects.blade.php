{{--
    Home page — projects.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Projects --}}
        <section id="projects" class="border-t border-(--pf-border) pf-section-alt px-6 py-16 sm:py-20">
            <div class="mx-auto max-w-6xl">
                @if ($projects->isNotEmpty())
                    <div data-pf-reveal class="max-w-2xl">
                        <span class="pf-eyebrow pf-mono"{!! $edit('theme_portfolio_section_projects_eyebrow') !!}>{{ $copy['projects']['eyebrow'] }}</span>
                        <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl"{!! $edit('theme_portfolio_section_projects_title') !!}>{{ $copy['projects']['title'] }}</h2>
                        <p class="mt-4 text-(--pf-text-muted)"{!! $edit('theme_portfolio_section_projects_subtitle') !!}>{{ $copy['projects']['subtitle'] }}</p>
                    </div>

                    <div class="mt-10 grid gap-5 sm:grid-cols-2"{!! ($projects->first()['managed'] ?? false) ? '' : $editList('theme_portfolio_projects', 'project', [$fT('title', 'Project name'), $fT('image', 'Screenshot', 'media'), $fT('icon', 'Icon'), $fT('description', 'What it does', 'textarea'), $fT('tech', 'Tech stack (comma separated)'), $fT('stats', 'Badge'), $fT('link', 'Live site'), $fT('repo', 'Source code')], 12, ['title' => 'New project', 'icon' => '🚀', 'description' => 'Describe the problem it solved and your part in it.', 'tech' => 'Laravel, MySQL', 'stats' => 'In progress']) !!}>
                    @foreach ($projects as $index => $project)
                        <div data-pf-reveal{!! $project['_i'] === null ? '' : $editRow($project['_i']) !!} class="pf-card pf-card-hover pf-card-rail group relative flex flex-col overflow-hidden rounded-2xl"
                            style="--pf-reveal-delay: {{ ($index % 2) * 90 }}ms">
                            @if (isset($project['id']))
                                @include('partials._admin-record-edit-link', ['url' => route('admin.portfolio.projects.edit', $project['id']), 'label' => 'Edit project'])
                            @endif
                            {{-- A screenshot is the single strongest thing a project
                                 card can carry, so it goes first and full-bleed. A
                                 project without one is not given an empty frame �
                                 the body just closes up, because a card showing a
                                 placeholder reads as an unfinished card. --}}
                            @if (filled($project['image']))
                                <div class="pf-shot border-b border-(--pf-border)">
                                    <img src="{{ $project['image'] }}" alt="{{ $project['title'] }}" width="600" height="400"
                                        class="h-full w-full object-cover" loading="lazy" decoding="async">
                                </div>
                            @endif

                            {{-- p-6 only when there is a shot; a shot already
                                 provides the top spacing, and doubling it looks
                                 like a mistake. --}}
                            <div class="{{ filled($project['image']) ? 'p-6' : 'p-6 pt-6' }} flex flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    @if (! filled($project['image']))
                                        <span class="pf-skill-mark text-2xl" aria-hidden="true">{{ $project['icon'] ?: '?' }}</span>
                                    @elseif (filled($project['icon']))
                                        <span class="pf-skill-mark text-2xl" aria-hidden="true">{{ $project['icon'] }}</span>
                                    @endif
                                    @if ($project['stats'])
                                        <span class="pf-chip pf-mono px-3 py-1 text-[10px]"{!! $project['_i'] === null ? '' : $edit('theme_portfolio_projects', $project['_i'], 'stats') !!}>{{ $project['stats'] }}</span>
                                    @endif
                                </div>

                                <h3 class="pf-heading mt-5 text-lg font-semibold"{!! $project['_i'] === null ? '' : $edit('theme_portfolio_projects', $project['_i'], 'title') !!}>{{ $project['title'] }}</h3>
                                @if ($project['description'])
                                    <p class="mt-2.5 flex-1 text-sm leading-relaxed text-(--pf-text-muted)"{!! $project['_i'] === null ? '' : $edit('theme_portfolio_projects', $project['_i'], 'description') !!}>{{ $project['description'] }}</p>
                                @endif

                                @if (filled($project['tech']) || ($project['_i'] !== null && \App\Support\SiteEditor::active(request())))
                                    <div class="mt-5 flex flex-wrap gap-1.5"{!! $project['_i'] === null ? '' : \App\Support\SiteEditor::tags('theme_portfolio_projects', $project['_i'], 'tech') !!}>
                                        @foreach ($project['tech'] as $tech)
                                            <span class="pf-chip pf-mono px-2.5 py-1 text-[10px]"{!! $project['_i'] === null ? '' : \App\Support\SiteEditor::tag() !!}>{{ $tech }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Live site and source are separate links because a
                                     reviewer asks two different questions: does it run,
                                     and can I read how it was built. Showing one and
                                     hiding the other answers neither on its own. --}}
                                @if (filled($project['link']) || filled($project['repo']))
                                    <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2">
                                        @if (filled($project['link']))
                                            <a href="{{ $project['link'] }}" target="_blank" rel="noopener"
                                                class="pf-mono inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wider text-(--pf-primary) uppercase">
                                                Live site
                                                <svg class="h-3.5 w-3.5 transition-transform duration-300 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <line x1="5" y1="12" x2="19" y2="12" />
                                                    <polyline points="12 5 19 12 12 19" />
                                                </svg>
                                            </a>
                                        @endif

                                        @if (filled($project['repo']))
                                            <a href="{{ $project['repo'] }}" target="_blank" rel="noopener"
                                                class="pf-mono inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wider text-(--pf-text-muted) uppercase transition-colors hover:text-(--pf-primary)">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.55v-2.15c-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.68-1.28-1.68-1.04-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11 11 0 0 1 5.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.12 3.05.74.81 1.18 1.83 1.18 3.09 0 4.42-2.69 5.39-5.25 5.68.41.36.78 1.06.78 2.14v3.17c0 .3.21.67.8.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z" />
                                                </svg>
                                                Code
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                    </div>
                @endif
            </div>
        </section>
