{{-- A theme may bring its own frame for the sign-in screens by shipping
     views/partials/_auth-shell. The wide two-pane screen keeps the shared one. --}}
@php
    $themeShell = ($wide ?? false) ? null : \App\Support\Themes::view('partials/_auth-shell');
@endphp
@if ($themeShell)
    @include($themeShell)
@else
    <x-layouts::auth.split :title="$title ?? null" :page="$page ?? null" :description="$description ?? null" :noindex="$noindex ?? null" :custom-code="$customCode ?? false" :seo-meta="$seoMeta ?? false" :passkeys="$passkeys ?? false" :wide="$wide ?? false">
        {{ $slot }}
    </x-layouts::auth.split>
@endif
