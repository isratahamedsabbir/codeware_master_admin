<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
    @include('theme-company::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-800 antialiased">
@include('partials._custom-code-body-open')

@php
    use Themes\Company\Support\CompanyProfile as Profile;

    $hero = Profile::hero();
    $stats = Profile::stats();
    $clients = Profile::clients();
    $about = Profile::about();
    $highlights = Profile::highlights();
    $process = Profile::process();
    $team = Profile::team();
    $testimonials = Profile::testimonials();
    $cta = Profile::cta();

    // Active services only, in the order they are edited in the admin.
    $services = \App\Support\Features::enabled('services')
        ? \App\Models\Service::active()->orderBy('sort_order')->orderBy('id')->get()
        : collect();

    // Projects and case studies are managed in Admin → Portfolio.
    $portfolioOn = \App\Support\Features::enabled('portfolio');
    $projects = $portfolioOn ? \App\Models\PortfolioItem::active()->projects()->ordered()->limit(6)->get() : collect();
    $caseStudies = $portfolioOn ? \App\Models\PortfolioItem::active()->caseStudies()->ordered()->limit(3)->get() : collect();

    $latestPosts = \App\Support\Features::enabled('blog')
        ? \App\Models\Post::published()->with('page')->whereHas('page')->orderByDesc('published_at')->orderByDesc('id')->limit(3)->get()
        : collect();

    // Contact: the shared form block plus whatever company details are set.
    $contactBlock = \App\Support\PageBlocks::for('contact');
    $contactDetails = collect([
        ['label' => __('Email'), 'value' => trim((string) \App\Models\Setting::get('contact_email', '')), 'href' => null],
        ['label' => __('Phone'), 'value' => trim((string) \App\Models\Setting::get('contact_phone', '')), 'href' => null],
        ['label' => __('Address'), 'value' => trim((string) \App\Models\Setting::get('contact_address', '')), 'href' => null],
    ])->filter(fn ($r) => $r['value'] !== '')->map(function ($r) {
        $r['href'] = match ($r['label']) {
            __('Email') => 'mailto:'.$r['value'],
            __('Phone') => 'tel:'.preg_replace('/[^\d+]/', '', $r['value']),
            default => null,
        };

        return $r;
    })->values();

    // Nav anchors only for sections that exist, so no link ever points at nothing.
    $nav = collect([
        __('About') => ($about['title'] || $about['text'] || $highlights->isNotEmpty()) ? '#about' : null,
        __('Services') => $services->isNotEmpty() ? '#services' : null,
        __('Work') => $projects->isNotEmpty() ? '#work' : null,
        __('Case studies') => $caseStudies->isNotEmpty() ? '#case-studies' : null,
        __('Team') => $team->isNotEmpty() ? '#team' : null,
    ])->filter()->all();
@endphp

@include('theme-company::partials._header')

<main>
    @include('theme-company::partials._home-hero')
    @include('theme-company::partials._home-clients')
    @include('theme-company::partials._home-about')
    @include('theme-company::partials._home-services')
    @include('theme-company::partials._home-work')
    @include('theme-company::partials._home-case-studies')
    @include('theme-company::partials._home-process')
    @include('theme-company::partials._home-team')
    @include('theme-company::partials._home-testimonials')
    @include('theme-company::partials._home-cta')
    @include('theme-company::partials._home-contact')
    @include('theme-company::partials._home-news')
</main>

@include('theme-company::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
