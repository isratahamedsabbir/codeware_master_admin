{{--
    The default theme is a way in, not a page: Admin / Dealer / Delivery login
    links and an owner-written intro, and nothing a search engine has any reason
    to keep. So it asks the auth layout for noindex + nofollow, and does not ask
    for the seo-meta block at all — a canonical URL and a set of og: tags on a
    page we are telling crawlers to drop is a sitemap entry and a social preview
    for a login screen. Themes::isIndexable() reads the same answer off this
    theme's theme.json for the sitemap, so the page and the sitemap cannot
    disagree about whether / is worth listing.
--}}
{{-- The SEO is the one picked under Page Settings → Home → SEO ($seoPage, from
     RendersHomePage). Whether this screen is indexed is that page's "no index"
     switch, written by the seo-meta block — Themes::isIndexable() reads the same
     answer for the sitemap. --}}
<x-layouts::auth :title="$title ?? null" :page="$seoPage ?? null" :seo-meta="true" :noindex="false" :custom-code="true">
    @php
        // The intro block is this theme's own settings, read from the theme.json
        // beside this file. See default/settings.blade.php for the admin side.
        $introHeading = \App\Support\ThemeSettings::localized('default', 'theme_default_intro_heading');
        $introText = \App\Support\ThemeSettings::localized('default', 'theme_default_intro_text');
        $editing = \App\Support\SiteEditor::active(request());
    @endphp

    <div class="flex flex-col items-center gap-8 text-center">
        @include('theme-default::partials._home-intro')

        @include('theme-default::partials._home-panels')

        <div class="text-white/80">@include('frontend.partials._language-switcher')</div>
    </div>
</x-layouts::auth>
