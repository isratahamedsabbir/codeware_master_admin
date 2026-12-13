{{--
    Home page — the CMS sections (Pages → Home → CMS cards).
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares ($heroSlides, $homeCategories, $sections, …) are in scope here.
--}}
    @foreach ($sections as $section)
        @continue(blank($section->localizedCards()))

        <section id="{{ $section->name }}" class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            @include('theme-classic_ecommerce::partials._section-heading', ['title' => $section->name, 'titleAttr' => \App\Support\SiteEditor::cmsName($section)])
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 md:gap-4" {!! \App\Support\SiteEditor::cmsList($section) !!}>
                @foreach ($section->localizedCards() as $ci => $card)
                    <div {!! \App\Support\SiteEditor::row($ci) !!} class="group overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-brand/40 hover:shadow-md">
                        @if ($card['image'])
                            <div class="relative aspect-[4/3] overflow-hidden bg-zinc-100">
                                <img src="{{ $card['image'] }}" alt="{{ $card['title'] }}" loading="lazy" decoding="async" width="800" height="600"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            </div>
                        @endif
                        <div class="p-3">
                            @if ($card['title'])
                                <h3 class="font-semibold text-sf-text" @if ($card['text_color']) style="color: {{ $card['text_color'] }}" @endif {!! \App\Support\SiteEditor::cmsText($section, $ci, 'title') !!}>{{ $card['title'] }}</h3>
                            @endif
                            @if ($card['subtitle'])
                                <p class="text-xs font-medium text-zinc-500" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'subtitle') !!}>{{ $card['subtitle'] }}</p>
                            @endif
                            @if ($card['description'])
                                <p class="mt-1.5 text-sm text-zinc-500 line-clamp-2" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'description') !!}>{{ $card['description'] }}</p>
                            @endif
                            @if ($card['button_label'] && $card['button_url'])
                                <a href="{{ \App\Support\HeroSlides::safeUrl($card['button_url']) ?: url('/') }}"
                                    class="mt-3 inline-block rounded-md bg-sf-button px-3 py-1.5 text-xs font-semibold text-sf-button-text transition hover:opacity-90">{{ $card['button_label'] }}</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
