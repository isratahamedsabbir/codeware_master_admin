@if ($clients->isNotEmpty())
    @php
        // Two rows sliding opposite ways once there are enough logos; a short list is one still row.
        $rows = $clients->count() >= 8 ? $clients->split(2) : collect([$clients]);
        $slides = $clients->count() >= 8;
    @endphp
    <section class="border-y border-(--co-line) bg-(--co-soft) py-16" aria-label="{{ __('Our clients') }}">
        <p class="px-5 text-center text-lg font-medium"{!! \App\Support\SiteEditor::attr('theme_company_clients_title') !!}>{{ \App\Support\SiteEditor::text('company', 'clients_title', __('Trusted by')) }}</p>
        <div class="co-wrap mt-9 space-y-8">
            @foreach ($rows as $row)
                <div class="{{ $slides ? 'co-marquee' : '' }}">
                    <div class="{{ $slides ? 'co-track' : 'flex flex-wrap justify-center gap-y-5' }} {{ $loop->index ? 'is-back' : '' }}" style="--t: {{ $row->count() * 5 }}s">
                        {{-- Four copies: half the track must outrun a wide screen. --}}
                        @foreach (range(1, $slides ? 4 : 1) as $copy)
                            @foreach ($row as $client)
                                <span class="mx-3 my-1 flex h-20 w-36 items-center justify-center rounded-2xl border border-(--co-line) bg-white px-4 shadow-sm sm:mx-6" @if ($copy > 1) aria-hidden="true" @endif>
                                    @if (filled($client['logo'] ?? ''))
                                        <img src="{{ $client['logo'] }}" alt="{{ $copy > 1 ? '' : $client['name'] }}" loading="lazy" decoding="async" class="max-h-12 max-w-full object-contain">
                                    @else
                                        <span class="text-center text-sm font-bold text-(--co-muted)">{{ $client['name'] }}</span>
                                    @endif
                                </span>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
