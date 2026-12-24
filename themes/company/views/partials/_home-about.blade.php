@if ($about['title'] || $about['text'] || $highlights->isNotEmpty())
    <section id="about" class="px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto grid max-w-6xl items-center gap-12 {{ filled($about['image']) ? 'lg:grid-cols-2' : '' }}">
            @if (filled($about['image']))
                <img src="{{ $about['image'] }}" alt="" loading="lazy" decoding="async" width="640" height="520" class="aspect-[5/4] w-full rounded-3xl object-cover shadow-lg">
            @endif

            <div>
                <p class="text-xs font-bold uppercase tracking-widest" style="color: var(--co-accent)">{{ __('About us') }}</p>
                @if ($about['title'])
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl">{{ $about['title'] }}</h2>
                @endif
                @if ($about['text'])
                    <p class="mt-4 whitespace-pre-line leading-relaxed text-zinc-600">{{ $about['text'] }}</p>
                @endif

                @if ($highlights->isNotEmpty())
                    <ul class="mt-6 space-y-4">
                        @foreach ($highlights as $item)
                            <li class="flex gap-3">
                                <span class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-white" style="background: var(--co-accent)" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" class="h-3 w-3 fill-none stroke-current" stroke-width="3"><path d="m5 12 5 5 9-10"/></svg>
                                </span>
                                <div>
                                    <p class="font-semibold text-zinc-900">{{ $item['title'] }}</p>
                                    @if (filled($item['description'] ?? ''))<p class="text-sm text-zinc-600">{{ $item['description'] }}</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>
@endif
