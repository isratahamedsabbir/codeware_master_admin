{{--
    A row of two banner slots between home sections ($firstSlot and $firstSlot + 1).
    A slot holds the advertisement the owner picked (or, until they pick, the next
    running one — see App\Support\HomeAdSlots). Visitors see only filled slots; in
    the on-site editor an empty slot is a dashed box, and clicking any slot opens
    the picker listing the ads added in the admin.
--}}
@php
    $editing = \App\Support\SiteEditor::active(request());
    $cells = [$firstSlot, $firstSlot + 1];
    $filled = collect($cells)->filter(fn ($n) => \App\Support\HomeAdSlots::get($n))->count();
@endphp

@if ($filled > 0 || $editing)
    <section class="mx-auto w-full max-w-7xl px-4 pt-8 sm:px-6" @if ($filled === 0) data-ad-empty @endif>
        <div class="grid gap-3 sm:grid-cols-2 md:gap-4">
            @foreach ($cells as $n)
                @php $ad = \App\Support\HomeAdSlots::get($n); @endphp
                @if ($ad)
                    <a href="{{ route('advertisements.click', $ad->code) }}" target="_blank" rel="noopener noreferrer nofollow"
                        @class(['group block overflow-hidden rounded-card bg-zinc-100', 'sm:col-span-2' => $filled === 1])
                        title="{{ $ad->name }}" {!! \App\Support\SiteEditor::adSlot($n) !!}>
                        @if ($ad->image)
                            <img src="{{ $ad->image }}" alt="{{ $ad->name }}" loading="lazy" decoding="async"
                                class="aspect-[16/6] w-full object-cover transition duration-500 group-hover:scale-[1.02]" />
                        @endif
                    </a>
                @elseif ($editing)
                    <div data-ad-empty {!! \App\Support\SiteEditor::adSlot($n) !!}
                        class="flex aspect-[16/6] w-full items-center justify-center rounded-card border-2 border-dashed border-zinc-300 bg-white text-sm font-medium text-zinc-500">
                        + {{ __('Choose advertisement') }}
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endif
