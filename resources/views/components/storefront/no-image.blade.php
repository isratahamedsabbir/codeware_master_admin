{{--
    What stands in for a missing picture: the site icon (Settings → Site Icon), or
    a plain box while none is set. The size comes in as `class`. A picture that has
    a path but no file behind it is swapped by the script in partials/_head.
--}}
@php $siteIcon = \App\Models\Setting::get('site_icon'); @endphp
@if (filled($siteIcon))
    <img src="{{ versioned_asset($siteIcon) }}" alt="" loading="lazy" decoding="async" {{ $attributes->merge(['class' => 'object-contain']) }}>
@else
    <x-storefront.icon name="box" stroke="1.5" {{ $attributes }} />
@endif
