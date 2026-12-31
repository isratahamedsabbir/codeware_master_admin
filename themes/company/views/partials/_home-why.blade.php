@if ($highlights->isNotEmpty())
    <section id="why" class="co-section">
        <div class="co-wrap">
            @include('theme-company::partials._heading', ['key' => 'why', 'eyebrow' => __('Why us'), 'title' => __('The right foundation for what comes next.')])

            <ul class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($highlights as $item)
                    <li class="co-card p-7">
                        <span class="co-icon">@include('theme-company::partials._icon', ['name' => ['award', 'sliders', 'layers', 'nodes', 'screen', 'briefcase'][$loop->index % 6]])</span>
                        <h3 class="mt-5 text-xl font-bold">{{ $item['title'] }}</h3>
                        @if (filled($item['description'] ?? ''))<p class="co-text mt-2 text-[15px]">{{ $item['description'] }}</p>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
