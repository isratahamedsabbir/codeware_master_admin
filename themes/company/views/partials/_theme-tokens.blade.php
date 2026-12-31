@php
    $accent = \App\Support\ThemeSettings::text('company', 'theme_company_accent_color');
    $accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $accent) ? $accent : '#f6941c';
    // A typeface picked in Theme Settings is meant for the headings too.
    $ownFont = \App\Support\ThemeFont::normalize(\App\Support\ThemeSettings::text('company', 'theme_company_font')) !== \App\Support\ThemeFont::THEME_DEFAULT;
@endphp
<style>
    :root {
        --co-accent: {{ $accent }};
        --co-accent-ink: color-mix(in srgb, {{ $accent }} 80%, #5a1a00);
        --co-grad: linear-gradient(100deg, {{ $accent }}, {{ $accent }});
        --co-head: {!! $ownFont ? 'inherit' : "'Manrope', 'Inter', ui-sans-serif, system-ui, sans-serif" !!};
        --color-brand: {{ $accent }};
    }
    /* The gradient leans to a neighbouring hue, whatever the accent is. */
    @supports (color: oklch(from red l c h)) {
        :root {
            --co-accent-ink: oklch(from {{ $accent }} calc(l - .13) c calc(h - 8));
            --co-grad: linear-gradient(100deg, {{ $accent }}, oklch(from {{ $accent }} calc(l - .05) calc(c + .02) calc(h - 22)));
        }
    }
</style>
