@php($showImage = filled($about['image']) || \App\Support\SiteEditor::active(request()))
@if ($about['title'] || $about['text'])
    <section id="about" class="co-section">
        <div class="co-wrap grid items-center gap-12 {{ $showImage ? 'lg:grid-cols-2' : '' }}">
            <div>
                <p class="co-pill">{{ __('About us') }}</p>
                @if ($about['title'])
                    <h2 class="co-title mt-5">{{ $about['title'] }}</h2>
                @endif
                @if ($about['text'])
                    <p class="co-text mt-5 max-w-2xl whitespace-pre-line">{{ $about['text'] }}</p>
                @endif
                <a href="#contact" class="co-btn co-btn-line mt-7">{{ __('Talk to us') }} @include('theme-company::partials._arrow')</a>
            </div>

            @if ($showImage)
                <div class="relative" {!! \App\Support\SiteEditor::image('theme_company_about_image') !!}>
                    @if (filled($about['image']))
                        <img src="{{ $about['image'] }}" alt="" loading="lazy" decoding="async" width="640" height="520" class="aspect-[5/4] w-full rounded-3xl object-cover">
                    @else
                        {{-- Edit mode only: somewhere to click before there is a picture. --}}
                        <div class="flex aspect-[5/4] w-full items-center justify-center rounded-3xl border-2 border-dashed border-zinc-300 text-sm text-zinc-400">{{ __('No image yet') }}</div>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endif
