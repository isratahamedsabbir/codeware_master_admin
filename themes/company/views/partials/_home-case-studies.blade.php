@if ($caseStudies->isNotEmpty())
    <section id="case-studies" class="bg-zinc-50 px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('Case studies'), 'title' => __('Results we delivered'), 'subtitle' => __('How we took on a challenge, and what changed.')])

            <div class="mt-12 grid gap-8 md:grid-cols-3">
                @foreach ($caseStudies as $item)
                    @include('theme-company::partials._portfolio-card', ['item' => $item])
                @endforeach
            </div>

            <p class="mt-10 text-center"><a href="{{ route('portfolio.case-studies') }}" class="text-sm font-semibold hover:underline" style="color: var(--co-accent)">{{ __('All case studies') }} →</a></p>
        </div>
    </section>
@endif
