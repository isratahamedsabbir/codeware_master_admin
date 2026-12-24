<section class="relative overflow-hidden bg-gradient-to-b from-zinc-50 to-white">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 {{ filled($hero['image']) ? 'lg:grid-cols-2' : '' }}">
        <div class="{{ filled($hero['image']) ? '' : 'mx-auto max-w-3xl text-center' }}">
            @if ($hero['eyebrow'])
                <p class="inline-block rounded-full px-3 py-1 text-xs font-semibold" style="color: var(--co-accent); background: color-mix(in srgb, var(--co-accent) 10%, white)">{{ $hero['eyebrow'] }}</p>
            @endif
            <h1 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight text-zinc-900 sm:text-6xl">{{ $hero['title'] }}</h1>
            @if ($hero['subtitle'])
                <p class="mt-5 text-lg leading-relaxed text-zinc-600">{{ $hero['subtitle'] }}</p>
            @endif
            @if ($hero['cta_label'] || $hero['cta2_label'])
                <div class="mt-8 flex flex-wrap gap-3 {{ filled($hero['image']) ? '' : 'justify-center' }}">
                    @if ($hero['cta_label'])
                        <a href="{{ $hero['cta_url'] }}" class="rounded-full px-7 py-3 text-sm font-semibold text-white shadow-sm hover:opacity-90" style="background: var(--co-accent)">{{ $hero['cta_label'] }}</a>
                    @endif
                    @if ($hero['cta2_label'])
                        <a href="{{ $hero['cta2_url'] }}" class="rounded-full border border-zinc-300 px-7 py-3 text-sm font-semibold text-zinc-800 hover:bg-zinc-100">{{ $hero['cta2_label'] }}</a>
                    @endif
                </div>
            @endif
        </div>

        @if (filled($hero['image']))
            <img src="{{ $hero['image'] }}" alt="" fetchpriority="high" width="640" height="480" class="aspect-[4/3] w-full rounded-3xl object-cover shadow-xl">
        @endif
    </div>

    @if ($stats->isNotEmpty())
        <div class="mx-auto max-w-6xl px-4 pb-14 sm:px-6">
            <dl class="grid grid-cols-2 gap-6 rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm sm:grid-cols-{{ min($stats->count(), 4) }}">
                @foreach ($stats as $stat)
                    <div class="text-center">
                        <dd class="text-3xl font-extrabold" style="color: var(--co-accent)">{{ $stat['value'] }}</dd>
                        <dt class="mt-1 text-sm text-zinc-600">{{ $stat['label'] }}</dt>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif
</section>
