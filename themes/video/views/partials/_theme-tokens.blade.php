@php
    $accent = \App\Support\ThemeSettings::text('video', 'theme_video_accent_color');
    $accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $accent) ? $accent : '#dc2626';
@endphp
<style>
    :root {
        --vd-accent: {{ $accent }};
        --color-brand: {{ $accent }};
    }
</style>
