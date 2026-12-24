@php
    $accent = \App\Support\ThemeSettings::text('company', 'theme_company_accent_color');
    $accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $accent) ? $accent : '#2563eb';
@endphp
<style>
    :root {
        --co-accent: {{ $accent }};
        --color-brand: {{ $accent }};
    }
</style>
