{{--
    Home page — CMS sections of the "home" page.
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares are in scope here.
--}}
    {{-- CMS sections of the "home" page --}}
    @foreach ($sections as $section)
        @continue(blank($section->localizedCards()))
        <section id="{{ $section->name }}" class="mx-auto max-w-[1400px] px-4 py-12 sm:px-8">
            <h2 class="mb-7 text-[1.35rem] font-extrabold uppercase tracking-tight text-[#1a1a1a] sm:text-[1.6rem]" {!! \App\Support\SiteEditor::cmsName($section) !!}>{{ $section->name }}</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" {!! \App\Support\SiteEditor::cmsList($section) !!}>
                @foreach ($section->localizedCards() as $ci => $card)
                    <div {!! \App\Support\SiteEditor::row($ci) !!} class="overflow-hidden rounded-2xl border border-gray-100 bg-white transition hover:shadow-xl">
                        @if ($card['image'])
                            <img decoding="async" src="{{ $card['image'] }}" alt="{{ $card['title'] }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        @endif
                        <div class="p-4">
                            @if ($card['title'])<h3 class="font-bold text-gray-900" @if ($card['text_color']) style="color: {{ $card['text_color'] }}" @endif {!! \App\Support\SiteEditor::cmsText($section, $ci, 'title') !!}>{{ $card['title'] }}</h3>@endif
                            @if ($card['subtitle'])<p class="text-xs font-medium text-gray-400" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'subtitle') !!}>{{ $card['subtitle'] }}</p>@endif
                            @if ($card['description'])<p class="mt-1.5 line-clamp-2 text-sm text-gray-500" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'description') !!}>{{ $card['description'] }}</p>@endif
                            @if ($card['button_label'] && $card['button_url'])
                                <a href="{{ \App\Support\HeroSlides::safeUrl($card['button_url']) ?: url('/') }}" class="mt-3 inline-block rounded-full bg-[var(--me-accent)] px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-white">{{ $card['button_label'] }}</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
