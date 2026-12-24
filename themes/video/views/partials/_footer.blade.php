@php
    $siteName = (\App\Models\Setting::get('site_name') ?: config('app.name'));

    $socials = collect([
        'facebook' => 'Facebook',
        'twitter' => 'Twitter / X',
        'instagram' => 'Instagram',
        'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn',
    ])->map(fn ($label, $platform) => ['url' => \App\Models\SocialLink::url($platform), 'label' => $label])
      ->filter(fn ($social) => filled($social['url']));
@endphp

<footer class="mt-16 border-t border-zinc-200 px-4 py-8 text-sm text-zinc-500 sm:px-6">
    <div class="mx-auto flex max-w-[1800px] flex-col items-center gap-3 sm:flex-row sm:justify-between">
        <p>&copy; {{ now()->setTimezone(display_timezone())->year }} {{ $siteName }}. {{ __('All rights reserved.') }}</p>
        @if ($socials->isNotEmpty())
            <div class="flex flex-wrap justify-center gap-4">
                @foreach ($socials as $social)
                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener" class="hover:text-zinc-900">{{ $social['label'] }}</a>
                @endforeach
            </div>
        @endif
    </div>
</footer>
