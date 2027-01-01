@php
    $showImage = filled($hero['image']) || \App\Support\SiteEditor::active(request());
    $tech = \Themes\Company\Support\CompanyProfile::tech();
    $coreIcon = \App\Models\Setting::get('site_icon');
    // Whole sets of the logos, about 45 in all, so the circle closes without two alike side by side.
    $slots = $tech->isEmpty() ? 0 : max(1, (int) round(45 / $tech->count())) * $tech->count();
@endphp
<section class="co-hero">
    <div class="co-wrap relative z-10 pt-28 text-center sm:pt-32">
        @if ($hero['eyebrow'])
            <p class="inline-flex items-center gap-2.5 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-xs font-medium text-white/90">
                <span class="size-1.5 rounded-full" style="background: var(--co-accent)" aria-hidden="true"></span>{{ $hero['eyebrow'] }}
            </p>
        @endif
        <h1 class="co-hero-title mx-auto mt-6 max-w-3xl">{{ \Themes\Company\Support\CompanyProfile::headline($hero['title']) }}</h1>
        @if ($hero['subtitle'])
            <p class="mx-auto mt-8 max-w-xl leading-relaxed text-white/75">{{ $hero['subtitle'] }}</p>
        @endif
        @if ($hero['cta_label'] || $hero['cta2_label'])
            <div class="mt-7 flex flex-wrap items-center justify-center gap-x-6 gap-y-3">
                @if ($hero['cta_label'])
                    <a href="{{ $hero['cta_url'] }}" class="co-btn co-btn-main">@include('theme-company::partials._icon', ['name' => 'phone']) {{ $hero['cta_label'] }}</a>
                @endif
                @if ($hero['cta2_label'])
                    <a href="{{ $hero['cta2_url'] }}" class="co-btn px-1! text-white">{{ $hero['cta2_label'] }} <span class="-my-1 flex size-7 items-center justify-center rounded-full bg-white/15">@include('theme-company::partials._arrow')</span></a>
                @endif
            </div>
        @endif
    </div>

    @if ($slots)
        <div class="co-orbit mx-auto max-w-[76rem] max-sm:-mt-24!">
            <div class="co-wheel" aria-hidden="true">
                @for ($i = 0; $i < $slots; $i++)
                    <span style="--a: {{ round($i * 360 / $slots, 3) }}deg"><img src="{{ $tech[$i % $tech->count()]['icon'] }}" alt="" width="50" height="50" decoding="async"></span>
                @endfor
            </div>
            @if (filled($coreIcon))
                <span class="co-core"><img src="{{ versioned_asset($coreIcon) }}" alt="" class="max-h-12 max-w-14 object-contain" decoding="async"></span>
            @endif
            <p class="sr-only">{{ __('Technologies we use') }}: {{ $tech->pluck('name')->implode(', ') }}</p>
        </div>
    @endif

    <div class="{{ $showImage ? 'h-16' : 'h-40' }}"></div>

    @if ($showImage)
        <div class="co-wrap relative z-10 pb-6">
            <div {!! \App\Support\SiteEditor::image('theme_company_hero_image') !!}>
                @if (filled($hero['image']))
                    <img src="{{ $hero['image'] }}" alt="" fetchpriority="high" width="1200" height="600" class="aspect-[2/1] w-full rounded-3xl object-cover shadow-2xl">
                @else
                    {{-- Edit mode only: somewhere to click before there is a picture. --}}
                    <div class="flex aspect-[4/1] w-full items-center justify-center rounded-3xl border-2 border-dashed border-zinc-300 bg-white text-sm text-zinc-400">{{ __('No image yet') }}</div>
                @endif
            </div>
        </div>
    @endif
</section>

@if ($stats->isNotEmpty())
    <section class="co-wrap pt-6" aria-label="{{ __('Key numbers') }}">
        <dl class="flex flex-wrap justify-center gap-x-16 gap-y-8">
            @foreach ($stats as $stat)
                <div class="min-w-32 text-center">
                    <dd class="text-4xl font-extrabold tracking-tight sm:text-5xl" style="font-family: var(--co-head)">{{ $stat['value'] }}</dd>
                    <dt class="co-text mt-1 text-sm">{{ $stat['label'] }}</dt>
                </div>
            @endforeach
        </dl>
    </section>
@endif
