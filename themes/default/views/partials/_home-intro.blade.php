{{--
    Home page — the owner-written intro (heading and text).
    Included by views/index.blade.php, which reads the intro settings ($introHeading,
    $introText) and $editing.
--}}
        @if ($introHeading || $introText || $editing)
            <div class="max-w-md space-y-2">
                @if ($introHeading || $editing)
                    <h1 class="text-2xl font-bold text-white" {!! \App\Support\SiteEditor::attr('theme_default_intro_heading') !!}>{{ $introHeading ?: __('Add a heading') }}</h1>
                @endif
                @if ($introText || $editing)
                    <p class="text-sm text-white/70" {!! \App\Support\SiteEditor::attr('theme_default_intro_text') !!}>{{ $introText ?: __('Add a short description') }}</p>
                @endif
            </div>
        @endif
