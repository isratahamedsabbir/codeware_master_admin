{{--
    Home page — hero slider.
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares are in scope here.
--}}
    {{-- Hero slider --}}
    <section class="group relative flex h-[440px] items-center overflow-hidden bg-[#f8f9fa] px-6 sm:h-[520px] lg:h-[600px] lg:px-16"
        x-data="{ active: 0, count: {{ count($heroSlides) }}, timer: null,
            go(i) { this.active = (i + this.count) % this.count },
            start() { clearInterval(this.timer); this.timer = setInterval(() => this.go(this.active + 1), 6000) } }"
        x-init="start()" @mouseenter="clearInterval(timer)" @mouseleave="start()">
        <div class="absolute inset-0">
            @foreach ($heroSlides as $i => $slide)
                <div class="absolute inset-0 bg-cover bg-center transition-opacity duration-1000"
                    :class="active === {{ $i }} ? 'opacity-100' : 'opacity-0'"
                    style="background-image: url('{{ $slide['image'] }}')"></div>
            @endforeach
            <div class="absolute inset-0 bg-gradient-to-r from-white/90 via-white/60 to-transparent"></div>
        </div>

        <div class="relative z-10 flex-1" {!! \App\Support\SiteEditor::list($heroKey, 'slide', [
            ['name' => 'title', 'label' => 'Headline'],
            ['name' => 'subtitle', 'label' => 'Second line (accent colour)'],
            ['name' => 'badge', 'label' => 'Badge'],
            ['name' => 'button', 'label' => 'Button label'],
            ['name' => 'link', 'label' => 'Button link'],
            ['name' => 'image', 'label' => 'Background image', 'type' => 'media', 'size' => [1920, 600]],
        ], 6, ['title' => 'NEW SLIDE', 'subtitle' => 'SECOND LINE', 'badge' => 'NEW', 'button' => 'SHOP NOW', 'link' => '/shop', 'image' => $sample]) !!}>
            @foreach ($heroSlides as $i => $slide)
                <div x-show="active === {{ $i }}" @if ($i > 0) x-cloak @endif {!! ($slide['_i'] ?? null) === null ? '' : \App\Support\SiteEditor::row($slide['_i']) !!}>
                    <div class="mb-6 inline-block bg-[#1a1a1a] px-5 py-2 text-[0.75rem] font-bold tracking-[0.2em] text-white" {!! $sf($slide, 'badge') !!}>{{ $slide['badge'] }}</div>
                    <h1 class="mb-5 text-4xl font-black leading-[1.05] tracking-tight text-[#1a1a1a] sm:text-5xl lg:text-[4.25rem]">
                        <span {!! $sf($slide, 'title') !!}>{{ $slide['title'] }}</span><br><span style="color: var(--me-accent)" {!! $sf($slide, 'subtitle') !!}>{{ $slide['subtitle'] }}</span>
                    </h1>
                    <p class="mb-9 text-sm font-bold uppercase tracking-[0.35em] text-gray-500">{{ __('Exclusive design') }}</p>
                    <a href="{{ $slide['link'] }}" class="inline-block bg-[#1a1a1a] px-10 py-4 text-sm font-bold uppercase tracking-widest text-white transition-all duration-300 hover:-translate-y-1 hover:bg-[var(--me-accent)]"><span {!! $sf($slide, 'button') !!}>{{ $slide['button'] }}</span></a>
                </div>
            @endforeach
        </div>

        <button type="button" @click="go(active - 1)" aria-label="{{ __('Previous slide') }}"
            class="pointer-events-none absolute left-4 top-1/2 z-20 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/80 text-[#1a1a1a] opacity-0 shadow-md backdrop-blur transition-all duration-300 hover:bg-[var(--me-accent)] hover:text-white group-hover:pointer-events-auto group-hover:opacity-100 sm:left-6">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6" /></svg>
        </button>
        <button type="button" @click="go(active + 1)" aria-label="{{ __('Next slide') }}"
            class="pointer-events-none absolute right-4 top-1/2 z-20 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/80 text-[#1a1a1a] opacity-0 shadow-md backdrop-blur transition-all duration-300 hover:bg-[var(--me-accent)] hover:text-white group-hover:pointer-events-auto group-hover:opacity-100 sm:right-6">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
        </button>

        <div class="absolute bottom-8 left-1/2 z-20 flex -translate-x-1/2 items-center gap-2.5">
            @foreach ($heroSlides as $i => $slide)
                <button type="button" @click="go({{ $i }})" aria-label="{{ __('Go to slide') }} {{ $i + 1 }}"
                    class="h-2.5 rounded-full transition-all duration-300"
                    :class="active === {{ $i }} ? 'w-8 bg-[var(--me-accent)]' : 'w-2.5 bg-gray-400/50 hover:bg-gray-500/70'"></button>
            @endforeach
        </div>
    </section>
