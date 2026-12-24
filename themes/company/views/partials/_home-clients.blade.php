@if ($clients->isNotEmpty())
    <section class="border-y border-zinc-100 bg-white px-4 py-10 sm:px-6" aria-label="{{ __('Our clients') }}">
        <p class="text-center text-xs font-semibold uppercase tracking-widest text-zinc-400">{{ __('Trusted by') }}</p>
        <div class="co-logos mx-auto mt-6 flex max-w-5xl flex-wrap items-center justify-center gap-x-12 gap-y-6">
            @foreach ($clients as $client)
                @if (filled($client['logo'] ?? ''))
                    <img src="{{ $client['logo'] }}" alt="{{ $client['name'] }}" loading="lazy" decoding="async" class="h-8 w-auto max-w-[9rem] object-contain sm:h-10">
                @else
                    <span class="text-lg font-bold text-zinc-400">{{ $client['name'] }}</span>
                @endif
            @endforeach
        </div>
    </section>
@endif
