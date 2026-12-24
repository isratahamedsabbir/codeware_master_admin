@if ($projects->isNotEmpty())
    <section id="work" class="px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('Portfolio'), 'title' => __('Selected work'), 'subtitle' => __('A few of the projects we are proud of.')])

            <div class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($projects as $item)
                    @include('theme-company::partials._portfolio-card', ['item' => $item])
                @endforeach
            </div>

            <p class="mt-10 text-center"><a href="{{ route('portfolio.projects') }}" class="text-sm font-semibold hover:underline" style="color: var(--co-accent)">{{ __('All projects') }} →</a></p>
        </div>
    </section>
@endif
