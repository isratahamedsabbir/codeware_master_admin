@if ($projects->isNotEmpty())
    <section id="work" class="co-section">
        <div class="co-wrap">
            <div class="flex flex-wrap items-end justify-between gap-6">
                @include('theme-company::partials._heading', ['key' => 'work', 'eyebrow' => __('Portfolio'), 'title' => __('Selected work')])
                <a href="{{ route('portfolio.projects') }}" class="co-btn co-btn-line">{{ __('All projects') }} @include('theme-company::partials._arrow')</a>
            </div>

            <div class="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($projects as $item)
                    @include('theme-company::partials._portfolio-card', ['item' => $item])
                @endforeach
            </div>
        </div>
    </section>
@endif
