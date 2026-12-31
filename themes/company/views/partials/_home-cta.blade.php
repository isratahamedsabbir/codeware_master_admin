@if ($cta['title'])
    <section class="co-wrap py-12">
        <div class="relative overflow-hidden rounded-[2rem] px-6 py-16 text-center text-white sm:px-12" style="background: radial-gradient(40rem 20rem at 50% 120%, color-mix(in srgb, var(--co-accent) 60%, transparent), transparent), var(--co-navy)">
            <h2 class="co-hero-title mx-auto max-w-3xl text-[clamp(1.9rem,4vw,3rem)]!">{{ \Themes\Company\Support\CompanyProfile::headline($cta['title']) }}</h2>
            @if ($cta['text'])<p class="mx-auto mt-4 max-w-2xl text-white/80">{{ $cta['text'] }}</p>@endif
            @if ($cta['label'])
                <a href="{{ $cta['url'] }}" class="co-btn co-btn-main mt-8">{{ $cta['label'] }} @include('theme-company::partials._arrow')</a>
            @endif
        </div>
    </section>
@endif
