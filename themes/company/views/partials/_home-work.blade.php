@if ($projects->isNotEmpty())
    <section id="work" class="px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('Portfolio'), 'title' => __('Selected work'), 'subtitle' => __('A few of the projects we are proud of.')])

            <div class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($projects as $project)
                    @php $href = filled($project['link'] ?? '') ? $project['link'] : null; @endphp
                    <article class="group relative overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm transition hover:shadow-lg">
                        <div class="aspect-[16/10] overflow-hidden bg-zinc-100">
                            @if (filled($project['image'] ?? ''))
                                <img src="{{ $project['image'] }}" alt="" loading="lazy" decoding="async" width="640" height="400" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full items-center justify-center text-4xl font-bold text-zinc-300">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($project['title'], 0, 1)) }}</div>
                            @endif
                        </div>
                        <div class="p-5">
                            @if (filled($project['category'] ?? ''))
                                <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--co-accent)">{{ $project['category'] }}</p>
                            @endif
                            <h3 class="mt-1 text-lg font-semibold text-zinc-900">
                                @if ($href)
                                    <a href="{{ $href }}" target="_blank" rel="noopener" class="after:absolute after:inset-0 after:content-['']">{{ $project['title'] }}</a>
                                @else
                                    {{ $project['title'] }}
                                @endif
                            </h3>
                            @if (filled($project['description'] ?? ''))
                                <p class="mt-2 text-sm leading-relaxed text-zinc-600">{{ $project['description'] }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
