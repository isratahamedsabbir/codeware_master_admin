@if ($caseStudies->isNotEmpty())
    <section id="case-studies" class="co-section bg-(--co-soft)">
        <div class="co-wrap">
            <div class="flex flex-wrap items-end justify-between gap-6">
                @include('theme-company::partials._heading', ['key' => 'case_studies', 'eyebrow' => __('Case studies'), 'title' => __('Results we delivered')])
                <a href="{{ route('portfolio.case-studies') }}" class="co-btn co-btn-line">{{ __('All case studies') }} @include('theme-company::partials._arrow')</a>
            </div>

            <div class="mt-12 grid gap-7 md:grid-cols-3">
                @foreach ($caseStudies as $item)
                    @include('theme-company::partials._portfolio-card', ['item' => $item])
                @endforeach
            </div>
        </div>
    </section>
@endif
