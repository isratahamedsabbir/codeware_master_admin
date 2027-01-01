<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Media Library</title>
    {{-- The admin's own Media Library picker, opened at once and framed by the
         storefront's on-site editor (App\Support\SiteEditor). A choice is posted
         to the parent window; closing the picker tells it to take the frame down. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body style="background: transparent">
    <livewire:admin.media-library.picker-modal />

    @include('partials._admin-loader-overlay')

    @fluxScripts

    <script>
        window.addEventListener('mediaPickerSelected', function (e) {
            window.parent.postMessage({ type: 'site-editor-media', url: e.detail.url }, '*');
        });
        window.addEventListener('media-picker-closed', function () {
            window.parent.postMessage({ type: 'site-editor-media-closed' }, '*');
        });

        function openPicker() {
            window.dispatchEvent(new CustomEvent('open-media-picker', {
                detail: { pickerId: 'site-editor', onlyImages: true, mimes: 'jpg,jpeg,png,gif,webp,avif', maxSizeKb: 4096 }
            }));
        }
        document.addEventListener('livewire:initialized', function () { setTimeout(openPicker, 150); });
    </script>
</body>

</html>
