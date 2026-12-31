@php
    use Themes\Company\Support\CompanyProfile as Profile;

    $footName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    $footBase = request()->routeIs('home') ? '' : url('/');
    $socials = Profile::socials();

    $columns = Profile::serviceGroups()->take(3)->map(fn ($g) => [
        'title' => $g['title'],
        'links' => $g['items']->map(fn ($i) => ['label' => $i['label'], 'url' => $i['url'] ?: $footBase.'#services']),
    ]);

    $columns->push(['title' => __('Our products'), 'links' => Profile::products()->map(fn ($p) => ['label' => $p['name'], 'url' => filled($p['url'] ?? '') ? $p['url'] : $footBase.'#products'])]);

    $columns->push(['title' => __('Resources'), 'links' => collect([
        \App\Support\Features::enabled('portfolio') ? ['label' => __('Projects'), 'url' => route('portfolio.projects')] : null,
        \App\Support\Features::enabled('portfolio') ? ['label' => __('Case studies'), 'url' => route('portfolio.case-studies')] : null,
        \App\Support\Features::enabled('blog') ? ['label' => __('News'), 'url' => route('blog')] : null,
        ['label' => __('Contact'), 'url' => $footBase.'#contact'],
    ])->filter()]);

    $columns = $columns->filter(fn ($c) => $c['links']->isNotEmpty());
@endphp

<footer class="co-dark px-3 pb-10 pt-10 text-sm sm:px-5">
    <div class="mx-auto grid max-w-[80rem] gap-10 rounded-[1.75rem] p-6 sm:p-11 lg:grid-cols-[19rem_minmax(0,1fr)]" style="background: radial-gradient(40rem 26rem at 0 0, #0c2030, transparent), #090d10">
        <div class="flex flex-col">
            <div class="flex-1 rounded-2xl bg-white/[.045] p-6">
                <p class="text-xl font-extrabold tracking-tight" style="font-family: var(--co-head)">{{ $footName }}</p>
                <ul class="mt-5 space-y-3 leading-7 text-white/75">
                    @foreach (Profile::contact()->reverse() as $row)
                        <li>@if ($row['href'])<a href="{{ $row['href'] }}" class="break-words hover:text-white">{{ $row['value'] }}</a>@else<span class="whitespace-pre-line">{{ $row['value'] }}</span>@endif</li>
                    @endforeach
                </ul>
                @if ($socials->isNotEmpty())
                    <ul class="mt-6 flex flex-wrap gap-2.5">
                        @foreach ($socials as $social)
                            <li><a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}" class="flex size-10 items-center justify-center rounded-full border border-white/20 text-white/85 transition hover:border-(--co-accent) hover:text-(--co-accent)">@include('theme-company::partials._social-icon', ['platform' => $social['platform'], 'class' => 'size-4'])</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <p class="mt-6 text-white/60">&copy; {{ now()->setTimezone(display_timezone())->year }} {{ $footName }}. {{ __('All rights reserved.') }}</p>
        </div>

        <nav class="grid content-start gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3 lg:pt-6" aria-label="{{ __('Footer') }}">
            @foreach ($columns as $column)
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/50">{{ $column['title'] }}</p>
                    <ul class="mt-4 space-y-1">
                        @foreach ($column['links'] as $link)
                            <li><a href="{{ $link['url'] }}" class="inline-block py-1.5 font-medium text-white/90 hover:text-(--co-accent)">{{ $link['label'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
    </div>
</footer>
