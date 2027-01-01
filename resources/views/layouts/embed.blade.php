<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ ($title ?? 'Editor') . ' — ' . config('app.name') }}</title>
    {{-- Bare shell for screens framed inside another page (the storefront's
         on-site editor): admin styles and Livewire, none of the panel chrome. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-zinc-50 text-zinc-800 antialiased dark:bg-zinc-900 dark:text-zinc-100">
    {{ $slot }}

    @include('partials._admin-loader-overlay')

    @fluxScripts
</body>

</html>
