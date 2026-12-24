@if ($cta['title'])
    <section class="px-4 py-12 sm:px-6">
        <div class="mx-auto max-w-6xl rounded-3xl px-6 py-14 text-center text-white sm:px-12" style="background: var(--co-accent)">
            <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $cta['title'] }}</h2>
            @if ($cta['text'])<p class="mx-auto mt-3 max-w-2xl text-white/85">{{ $cta['text'] }}</p>@endif
            @if ($cta['label'])
                <a href="{{ $cta['url'] }}" class="mt-8 inline-block rounded-full bg-white px-8 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-100">{{ $cta['label'] }}</a>
            @endif
        </div>
    </section>
@endif
