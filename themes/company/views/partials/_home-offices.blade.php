@if ($offices->isNotEmpty())
    <section id="offices" class="co-dark relative overflow-hidden pb-6 pt-24">
        <div class="co-globe" aria-hidden="true">
            <svg viewBox="0 0 200 200"><ellipse cx="100" cy="100" rx="99" ry="34"/><ellipse cx="100" cy="100" rx="99" ry="70"/><path d="M1 100h198M100 1v198"/><ellipse cx="100" cy="100" rx="34" ry="99"/><ellipse cx="100" cy="100" rx="70" ry="99"/></svg>
        </div>
        <div class="co-wrap relative">
            <h2 class="co-title whitespace-pre-line text-center text-white!"{!! \App\Support\SiteEditor::attr('theme_company_offices_title') !!}>{{ \App\Support\SiteEditor::text('company', 'offices_title', __('Our offices')) }}</h2>
            <ul class="mt-10 flex flex-wrap justify-center gap-5">
                @foreach ($offices as $office)
                    <li class="flex min-w-52 max-w-80 flex-1 flex-col rounded-2xl border border-white/15 bg-[#21303a]/85 p-6 text-center backdrop-blur-sm">
                        @if (filled($office['label'] ?? ''))<p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--co-accent)">{{ $office['label'] }}</p>@endif
                        <h3 class="mt-1.5 text-2xl font-bold">{{ $office['country'] }}</h3>
                        @if (filled($office['address'] ?? ''))<p class="mb-6 mt-3 flex-1 whitespace-pre-line text-sm leading-6 text-white/70">{{ $office['address'] }}</p>@endif
                        @if (filled($office['phone'] ?? ''))<a href="tel:{{ preg_replace('/[^\d+]/', '', $office['phone']) }}" class="text-sm font-semibold hover:underline">{{ $office['phone'] }}</a>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
