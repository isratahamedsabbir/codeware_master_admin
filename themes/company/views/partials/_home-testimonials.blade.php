@if ($testimonials->isNotEmpty())
    @php
        // Few quotes sit still in a row; from four up they slide, drawn twice for a seamless loop.
        $slides = $testimonials->count() > 3;
    @endphp
    <section id="testimonials" class="co-section" style="background: linear-gradient(120deg, color-mix(in srgb, var(--co-accent) 16%, white), color-mix(in srgb, var(--co-accent) 3%, white) 55%, color-mix(in srgb, var(--co-accent) 11%, white))">
        <div class="co-wrap">
            @include('theme-company::partials._heading', ['key' => 'testimonials', 'eyebrow' => __('Client perspectives'), 'title' => __('What our clients say')])
        </div>

        <div class="mx-auto mt-12 max-w-[88rem] {{ $slides ? 'co-marquee' : 'px-5 sm:px-8' }}" @if ($slides) tabindex="0" role="region" aria-label="{{ __('Client perspectives') }}" @endif>
            <div class="{{ $slides ? 'co-track' : 'flex flex-wrap justify-center gap-y-5' }}" style="--t: {{ $testimonials->count() * 9 }}s">
                @foreach (range(1, $slides ? 2 : 1) as $copy)
                    @foreach ($testimonials as $item)
                        <figure class="mr-5 flex w-[min(23rem,84vw)] flex-col rounded-3xl border border-(--co-line) bg-(--co-soft) p-7" @if ($copy === 2) aria-hidden="true" @endif>
                            <svg viewBox="0 0 40 28" class="h-7 w-10" style="fill: var(--co-accent-ink)" aria-hidden="true"><path d="M17 2C9 3 4 9 4 17c0 5 3 9 7.500 9S19 23 19 18.500 16 11 12 11c1-3 3-5 6-6zM37 2c-8 1-13 7-13 15 0 5 3 9 7.500 9S39 23 39 18.500 36 11 32 11c1-3 3-5 6-6z"/></svg>
                            @if (filled($item['title'] ?? ''))<h3 class="mt-6 text-xl font-bold leading-snug">{{ $item['title'] }}</h3>@endif
                            <blockquote class="co-text mt-3 flex-1 text-[15px]">{{ $item['quote'] }}</blockquote>
                            <figcaption class="mt-7 flex items-center gap-3">
                                @if (filled($item['logo'] ?? ''))
                                    <img src="{{ $item['logo'] }}" alt="" loading="lazy" decoding="async" width="44" height="44" class="size-11 shrink-0 rounded-full bg-white object-contain p-1">
                                @elseif (filled($item['author'] ?? ''))
                                    <span class="co-icon font-bold" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($item['author'], 0, 1)) }}</span>
                                @endif
                                <span>
                                    @if (filled($item['author'] ?? ''))<span class="block text-sm font-semibold">{{ $item['author'] }}</span>@endif
                                    @if (filled($item['role'] ?? ''))<span class="block text-xs text-(--co-muted)">{{ $item['role'] }}</span>@endif
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                @endforeach
            </div>
        </div>

        <p class="mt-12 text-center"><a href="#contact" class="co-btn co-btn-line">{{ __('Discuss your project') }} @include('theme-company::partials._arrow')</a></p>
    </section>
@endif
