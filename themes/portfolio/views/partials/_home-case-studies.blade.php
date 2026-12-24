{{--
    Home page — case studies.
    Records from Admin → Portfolio → Case Studies (the same ones the Company theme shows).
    Hidden while there are none, like every other section.
--}}
@php
    $caseStudies = \Themes\Portfolio\Support\PortfolioProfile::caseStudies();
    $csCopy = \Themes\Portfolio\Support\PortfolioProfile::section('case_studies');
@endphp
@if ($caseStudies->isNotEmpty())
    <section id="case-studies" class="border-t border-(--pf-border) px-6 py-16 sm:py-20">
        <div class="mx-auto max-w-6xl">
            <div data-pf-reveal class="max-w-2xl">
                <span class="pf-eyebrow pf-mono">{{ $csCopy['eyebrow'] }}</span>
                <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl">{{ $csCopy['title'] }}</h2>
                <p class="mt-4 text-(--pf-text-muted)">{{ $csCopy['subtitle'] }}</p>
            </div>

            <div class="mt-10 grid gap-5 lg:grid-cols-3">
                @foreach ($caseStudies as $index => $study)
                    <article data-pf-reveal class="pf-card pf-card-hover pf-card-rail relative flex flex-col overflow-hidden rounded-2xl" style="--pf-reveal-delay: {{ ($index % 3) * 90 }}ms">
                        @include('partials._admin-record-edit-link', ['url' => route('admin.portfolio.case-studies.edit', $study->id), 'label' => 'Edit case study'])
                        @if (filled($study->featured_image))
                            <div class="pf-shot border-b border-(--pf-border)">
                                <img src="{{ $study->featured_image }}" alt="{{ $study->title }}" width="600" height="400" class="h-full w-full object-cover" loading="lazy" decoding="async">
                            </div>
                        @endif
                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (array_filter([(string) $study->category, (string) $study->client]) as $chip)
                                    <span class="pf-chip pf-mono px-2.5 py-1 text-[10px]">{{ $chip }}</span>
                                @endforeach
                            </div>
                            <h3 class="pf-heading mt-4 text-lg font-semibold">{{ $study->title }}</h3>
                            @if (filled($study->summary))
                                <p class="mt-2.5 text-sm leading-relaxed text-(--pf-text-muted)">{{ $study->summary }}</p>
                            @endif

                            <dl class="mt-5 space-y-3 text-sm">
                                @foreach (['challenge' => 'Challenge', 'solution' => 'Solution', 'result' => 'Result'] as $field => $label)
                                    @if (filled($study->{$field}))
                                        <div>
                                            <dt class="pf-mono text-[10px] font-semibold tracking-wider text-(--pf-primary) uppercase">{{ $label }}</dt>
                                            <dd class="mt-1 leading-relaxed text-(--pf-text-muted)">{{ $study->{$field} }}</dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
