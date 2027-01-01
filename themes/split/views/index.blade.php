{{--
    The home page of the Split Login theme: the way into the panels, inside the
    same two-column frame as the login screens (partials/_auth-shell, which
    layouts::auth picks up while this theme is live). Indexing is decided by the
    page picked under Page Settings -> Home -> SEO ($seoPage).
--}}
<x-layouts::auth :title="$title ?? null" :page="$seoPage ?? null" :seo-meta="true" :noindex="false" :custom-code="true">
    @php
        $introHeading = \App\Support\ThemeSettings::localized('split', 'theme_split_intro_heading');
        $introText = \App\Support\ThemeSettings::localized('split', 'theme_split_intro_text');
    @endphp

    <h1 class="text-2xl font-bold text-white" {!! \App\Support\SiteEditor::attr('theme_split_intro_heading') !!}>
        {{ $introHeading ?: __('Welcome back') }}
    </h1>
    <p class="mt-3 text-sm text-slate-400" {!! \App\Support\SiteEditor::attr('theme_split_intro_text') !!}>
        {{ $introText ?: __('Sign in to continue to your :name account.', ['name' => \App\Models\Setting::get('site_name') ?: config('app.name')]) }}
    </p>

    @include('theme-split::partials._home-panels')

    <div class="mt-8 flex justify-center text-slate-400">@include('frontend.partials._language-switcher')</div>
</x-layouts::auth>
