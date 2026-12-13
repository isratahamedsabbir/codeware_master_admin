{{--
    Home page — additional CMS-authored sections.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Any additional CMS-authored sections get appended here --}}

        @foreach ($sections as $section)
            @continue(blank($section->localizedCards()))

            <section id="{{ $section->name }}" class="border-t border-(--pf-border) px-6 py-16 sm:py-20">
                <div class="mx-auto max-w-6xl">
                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" {!! \App\Support\SiteEditor::cmsList($section) !!}>
                        @foreach ($section->localizedCards() as $ci => $card)
                            <div {!! \App\Support\SiteEditor::row($ci) !!} class="pf-card pf-card-hover group overflow-hidden rounded-2xl">
                                @if ($card['image'])
                                    <div class="aspect-4/3 overflow-hidden">
                                        <img src="{{ $card['image'] }}" alt="{{ $card['title'] }}" loading="lazy" decoding="async" width="800" height="600"
                                            class="h-full w-full object-cover transition duration-500 group-hover:scale-105">

                                    </div>
                                @endif
                                <div class="p-5">
                                    @if ($card['title'])
                                        <h3 class="pf-heading text-base font-semibold" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'title') !!}>{{ $card['title'] }}</h3>
                                    @endif
                                    @if ($card['description'])
                                        <p class="mt-2 text-sm leading-relaxed text-(--pf-text-muted) line-clamp-2" {!! \App\Support\SiteEditor::cmsText($section, $ci, 'description') !!}>{{ $card['description'] }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
