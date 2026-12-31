@if ($process->isNotEmpty())
    <section id="process" class="co-section">
        <div class="co-wrap co-tabs grid items-center gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,43rem)]" x-data="{ i: 0, n: {{ $process->count() }} }" x-intersect.once.margin.500px="$el.querySelectorAll('img').forEach(img => img.loading = 'eager')">
            <div>
                @include('theme-company::partials._heading', ['key' => 'process', 'eyebrow' => __('Our process'), 'title' => __("A clear path.\nA shared direction."), 'text' => __('From the first conversation to the next release, keep the important decisions visible and the work focused on your goals.')])
                <a href="#contact" class="co-btn co-btn-line mt-7">{{ __('Discuss your requirements') }} @include('theme-company::partials._arrow')</a>
            </div>

            <div class="min-w-0">
                <div class="flex gap-7 overflow-x-auto pb-1">
                    @foreach ($process as $step)
                        <button type="button" x-on:click="i = {{ $loop->index }}" :class="{ 'is-on': i === {{ $loop->index }} }" :aria-pressed="i === {{ $loop->index }}"
                            class="group shrink-0 cursor-pointer text-[15px] font-medium text-(--co-muted) [&.is-on]:text-(--co-ink) {{ $loop->first ? 'is-on' : '' }}">
                            {{ $step['title'] }}
                            <span class="co-line mt-2.5 opacity-0 group-[.is-on]:opacity-100"><i x-on:animationend="i = (i + 1) % n"></i></span>
                        </button>
                    @endforeach
                </div>

                <div class="mt-6">
                    @foreach ($process as $step)
                        <div x-show="i === {{ $loop->index }}" @unless ($loop->first) x-cloak @endunless class="co-panel">
                            @if (filled($step['image'] ?? ''))
                                <img src="{{ $step['image'] }}" alt="{{ $step['title'] }}" loading="lazy" decoding="async" width="1040" height="670" class="aspect-[14/9] w-full rounded-3xl border border-(--co-line) object-cover">
                                @if (filled($step['description'] ?? ''))<p class="co-text mt-4 text-[15px]">{{ $step['description'] }}</p>@endif
                            @else
                                <div class="flex aspect-[14/9] flex-col justify-end rounded-3xl p-7 sm:p-10" style="background: linear-gradient(135deg, color-mix(in srgb, var(--co-accent) 34%, white), color-mix(in srgb, var(--co-accent) 7%, white))">
                                    <span class="text-7xl font-extrabold sm:text-8xl" style="font-family: var(--co-head); color: var(--co-accent-ink)" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <h3 class="mt-4 text-2xl font-bold">{{ $step['title'] }}</h3>
                                    @if (filled($step['description'] ?? ''))<p class="mt-2 max-w-lg text-[15px] leading-relaxed">{{ $step['description'] }}</p>@endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
