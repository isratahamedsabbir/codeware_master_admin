{{--
    Home page — technology.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Technology --}}
        <section id="technology" class="border-t border-(--pf-border) pf-section-alt px-6 py-16 sm:py-20">
            <div class="mx-auto max-w-6xl">
                @if ($skillGroups->isNotEmpty())
                    <div data-pf-reveal class="max-w-2xl">
                        <span class="pf-eyebrow pf-mono"{!! $edit('theme_portfolio_section_technology_eyebrow') !!}>{{ $copy['technology']['eyebrow'] }}</span>
                        <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl"{!! $edit('theme_portfolio_section_technology_title') !!}>{{ $copy['technology']['title'] }}</h2>
                        <p class="mt-4 text-(--pf-text-muted)"{!! $edit('theme_portfolio_section_technology_subtitle') !!}>{{ $copy['technology']['subtitle'] }}</p>
                    </div>

                    <div class="mt-10 space-y-9">
                    @foreach ($skillGroups as $groupName => $skills)
                        <div data-pf-reveal>
                            <div class="pf-mono mb-5 flex items-baseline gap-3">
                                <h3 class="pf-heading text-sm font-semibold tracking-wide">{{ $groupName }}</h3>
                                <span class="text-[11px] text-(--pf-text-muted)">{{ $skills->count() }}</span>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"{!! $editList('theme_portfolio_skills', 'skill', [$fT('name', 'Skill'), $fT('group', 'Group'), $fT('icon', 'Icon'), $fT('description', 'Description')], 40, ['name' => 'New skill', 'icon' => '⭐', 'description' => 'Short description', 'group' => (string) $groupName]) !!}>
                                @foreach ($skills as $skillIndex => $skill)
                                    <div data-pf-reveal{!! $editRow($skill['_i']) !!} class="pf-skill" style="--pf-reveal-delay: {{ ($skillIndex % 3) * 60 }}ms">
                                        <span class="pf-skill-mark" aria-hidden="true">{{ $skill['icon'] ?: '?' }}</span>
                                        <span class="min-w-0">
                                            <span class="pf-heading block text-sm font-semibold"{!! $edit('theme_portfolio_skills', $skill['_i'], 'name') !!}>{{ $skill['name'] }}</span>
                                            @if (filled($skill['description']))
                                                <span class="mt-0.5 block truncate text-[11px] text-(--pf-text-muted)"{!! $edit('theme_portfolio_skills', $skill['_i'], 'description') !!}>{{ $skill['description'] }}</span>
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    </div>
                @endif
            </div>
        </section>
