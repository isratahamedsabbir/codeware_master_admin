<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    {{-- Must be first in <head>: this decides whether the loader is shown on
         this visit, and it has to be decided before the body paints. See the
         partial. --}}
    @include('theme-portfolio::partials._loader-flag')
    @include('partials._head')
    @include('partials._seo-meta')
    {{-- The theme's own sheets. fonts.css carries the @font-face rules that
         used to be a Google Fonts @import inside style.css; it is listed first
         so the faces exist before anything asks for them, and the two roman
         faces are preloaded because the hero text is the LCP element and would
         otherwise wait on this sheet. The italic face is not preloaded � it is
         used for one label and would only be a wasted reservation. --}}
    <link rel="preload" href="{{ asset('fonts/instrument-sans/instrument-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('themes/portfolio/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/portfolio/css/style.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('themes/portfolio/css/polish.css') }}?v=21">
    <link rel="stylesheet" href="{{ asset('themes/portfolio/css/modern.css') }}?v=22">
    <style>[x-cloak]{display:none!important}</style>
    @include('partials._custom-code-head')
</head>
<body class="theme-portfolio antialiased">
@include('partials._custom-code-body-open')

    @php
        $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
        $siteIcon = \App\Models\Setting::get('site_icon_white') ?: \App\Models\Setting::get('site_icon');
        $contactAddress = \App\Models\Setting::get('contact_address');

        // Every section on this page is settings-driven and read through
        // Themes\Portfolio\Support\PortfolioProfile. Projects, Experience, Skills and
        // Testimonials each used to be backed by a table with its own admin CRUD
        // screen; they are lists in the settings table now, so there is one place
        // to edit the portfolio and one place for it to go wrong.
        $profile = \Themes\Portfolio\Support\PortfolioProfile::hero();
        // data-edit marker for the on-site editor; '' for ordinary visitors.
        $edit = fn (string $key, ?int $row = null, ?string $field = null) => \App\Support\SiteEditor::attr($key, $row, $field);
        // Same, for a list of rows: the container (with the fields a new row asks for) and each row.
        $editList = fn (string $key, string $label, array $fields, int $max = 12, array $defaults = []) => \App\Support\SiteEditor::list($key, $label, $fields, $max, $defaults);
        $editRow = fn (int $i) => \App\Support\SiteEditor::row($i);
        $copy = collect(['services', 'projects', 'experience', 'technology', 'testimonials', 'contact', 'writing'])
            ->mapWithKeys(fn (string $id) => [$id => \Themes\Portfolio\Support\PortfolioProfile::section($id)])
            ->all();
        $fT = fn (string $n, string $l, string $t = 'text') => ['name' => $n, 'label' => $l, 'type' => $t];
        $stats = \Themes\Portfolio\Support\PortfolioProfile::stats();
        $projects = \Themes\Portfolio\Support\PortfolioProfile::projects();
        $experience = \Themes\Portfolio\Support\PortfolioProfile::experiences();
        $skillGroups = \Themes\Portfolio\Support\PortfolioProfile::skillGroups();
        $testimonials = \Themes\Portfolio\Support\PortfolioProfile::testimonials();
        $education = \Themes\Portfolio\Support\PortfolioProfile::education();
        $certifications = \Themes\Portfolio\Support\PortfolioProfile::certifications();

        // Services are the exception to the settings-driven rule: they come from
        // the Service model and its admin CRUD screen, not from a settings
        // repeater. A service is something bookable and priced, so it has to
        // exist as a real record a booking can point at � a JSON list in the
        // settings table cannot be referenced by a foreign key. The old
        // theme_portfolio_services repeater is gone rather than left as a second
        // source; see PortfolioProfile::services().
        //
        // Sorted the way the admin list is, so the storefront order and the order
        // they are edited in are the same order. Only active services reach the
        // page: a booking form for a service the site will not otherwise admit to
        // offering is a way to collect a request nobody can act on.
        $services = \App\Models\Service::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // The blog teaser before the footer. Posts are read from the same Post
        // model the admin's Posts CRUD writes, exactly as the ecommerce theme's
        // blog page does � the two themes show the same content differently, and
        // there is one set of posts behind both.
        $latestPosts = \App\Models\Post::published()
            ->with('page')
            ->whereHas('page')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $contactEmail = $profile['email'];

        // The contact section is built out of up to three things: the form, the
        // contact details, and the social tiles. Which of them exist decides the
        // layout, so both are resolved once here rather than re-queried mid-markup.
        $contactBlock = \App\Support\PageBlocks::for('contact');

        // Read by the shared header and footer partials, and by the contact
        // column below. One method rather than a list rebuilt per view - see
        // Themes\Portfolio\Support\PortfolioSocials.
        $socials = \Themes\Portfolio\Support\PortfolioSocials::all();
        // The right-hand contact column, split by what is actually in it: a
        // "Contact information" card with nothing but social tiles under it is a
        // card with a heading and no rows. Both empty means the column is not
        // drawn at all � an empty bordered card reads as a bug, not as a page.
        $hasContactInfo = filled($contactEmail)
            || filled($contactAddress)
            || filled($profile['location']);
        $hasContactDetails = $hasContactInfo || $socials->isNotEmpty();
    @endphp

    {{-- After the settings read, because the sheet carries the site's own
         monogram and name. It is position:fixed over the page, so where it sits
         in the body does not decide what is seen first � the head flag decides
         that, before any of this paints. --}}
    @include('theme-portfolio::partials._loader')

    @include('theme-portfolio::partials._header')

    <main>
        @include('theme-portfolio::partials._home-hero')

        @include('theme-portfolio::partials._home-services')

        @include('theme-portfolio::partials._home-projects')

        @include('theme-portfolio::partials._home-case-studies')

        @include('theme-portfolio::partials._home-experience')

        @include('theme-portfolio::partials._home-technology')

        @include('theme-portfolio::partials._home-testimonials')

        @include('theme-portfolio::partials._home-cms-sections')

        @include('theme-portfolio::partials._home-contact')

        @include('theme-portfolio::partials._home-writing')
    </main>

    @include('theme-portfolio::partials._footer')

    @if (\App\Support\SiteEditor::toggleOn('portfolio', 'jet') || \App\Support\SiteEditor::toggleOn('portfolio', 'rockets'))
        @include('theme-portfolio::partials._plane')
    @endif

    @include('frontend.partials._chat-widget')
    <script src="{{ asset('themes/portfolio/js/script.js') }}?v=17" defer></script>
@include('partials._custom-code-body')
</body>
</html>
