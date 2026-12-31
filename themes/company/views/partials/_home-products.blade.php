@if ($products->isNotEmpty())
    <section id="products" class="co-section">
        <div class="co-wrap">
            @include('theme-company::partials._heading', ['key' => 'products', 'eyebrow' => __('Our products'), 'title' => __('Software built around real business needs.'), 'split' => true])

            <div class="co-tabs mx-auto mt-12 grid max-w-[62rem] items-center gap-8 lg:grid-cols-[minmax(0,25rem)_minmax(0,1fr)]" x-data="{ i: 0, n: {{ $products->count() }} }" x-intersect.once.margin.500px="$el.querySelectorAll('img').forEach(img => img.loading = 'eager')">
                <div class="space-y-1">
                    @foreach ($products as $item)
                        <button type="button" x-on:click="i = {{ $loop->index }}" :class="{ 'is-on': i === {{ $loop->index }} }" :aria-pressed="i === {{ $loop->index }}"
                            class="group flex w-full cursor-pointer items-center gap-4 rounded-2xl px-5 py-4 text-left transition {{ $loop->first ? 'is-on' : '' }} [&.is-on]:bg-[color-mix(in_srgb,var(--co-accent)_12%,white)]">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold group-[.is-on]:text-(--co-accent-ink)">{{ $item['name'] }}</span>
                                @if (filled($item['tagline'] ?? ''))<span class="mt-0.5 block text-[13px] text-(--co-muted)">{{ $item['tagline'] }}</span>@endif
                                <span class="co-line mt-3"><i x-on:animationend="i = (i + 1) % n"></i></span>
                            </span>
                            <span class="size-4 shrink-0">@include('theme-company::partials._arrow')</span>
                        </button>
                    @endforeach
                </div>

                <div>
                    @foreach ($products as $item)
                        <article x-show="i === {{ $loop->index }}" @unless ($loop->first) x-cloak @endunless class="co-panel co-card overflow-hidden rounded-3xl!">
                            @if (filled($item['image'] ?? ''))
                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async" width="1100" height="540" class="aspect-[2/1] w-full object-cover">
                            @endif
                            <div class="p-6 sm:p-7">
                                @if (filled($item['kicker'] ?? ''))<p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--co-accent-ink)">{{ $item['kicker'] }}</p>@endif
                                <h3 class="mt-1.5 text-2xl font-bold leading-tight">{{ filled($item['title'] ?? '') ? $item['title'] : $item['name'] }}</h3>
                                @if (filled($item['description'] ?? ''))<p class="co-text mt-3 text-sm">{{ $item['description'] }}</p>@endif
                                @if ($item['features']->isNotEmpty())
                                    <ul class="mt-4 flex flex-wrap gap-1.5">
                                        @foreach ($item['features'] as $feature)
                                            <li class="rounded-full border border-(--co-line) px-3 py-1 text-[11px] font-medium text-(--co-muted)">{{ $feature }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2">
                                    @if (filled($item['url'] ?? ''))
                                        <a href="{{ $item['url'] }}" class="co-btn co-btn-main">{{ __('Explore product') }} @include('theme-company::partials._arrow')</a>
                                    @endif
                                    <a href="#contact" class="co-btn {{ filled($item['url'] ?? '') ? 'px-0!' : 'co-btn-main' }}">{{ __('Ask about this product') }} @include('theme-company::partials._arrow')</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
