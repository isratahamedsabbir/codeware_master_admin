@php
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));
    $socials = \Themes\Company\Support\CompanyProfile::socials();
@endphp

<footer class="bg-zinc-950 px-4 py-10 text-sm text-zinc-400 sm:px-6">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-4 sm:flex-row sm:justify-between">
        <p>&copy; {{ now()->setTimezone(display_timezone())->year }} {{ $siteName }}. {{ __('All rights reserved.') }}</p>
        @if ($socials->isNotEmpty())
            <div class="flex flex-wrap justify-center gap-5">
                @foreach ($socials as $social)
                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener" class="hover:text-white">{{ $social['label'] }}</a>
                @endforeach
            </div>
        @endif
    </div>
</footer>
