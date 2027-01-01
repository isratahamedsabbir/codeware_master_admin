{{--
    Language menu for a theme header without one of its own design. Takes the header's
    text colour. Hidden when only one language is active or the switcher is off
    (Settings → Language switcher).
--}}
@php
    $languages = \App\Support\Locale::active();
    $currentLocale = \App\Support\Locale::current();
@endphp

@if ($languages->count() > 1 && (bool) \App\Models\Setting::get('language_switcher_enabled', true))
    <details class="group relative">
        <summary class="flex cursor-pointer list-none items-center gap-1 rounded-full px-2 py-1 text-xs font-bold uppercase [&::-webkit-details-marker]:hidden" aria-label="{{ __('Change language') }}">
            {{ $currentLocale }}
            <svg viewBox="0 0 24 24" class="size-3.5 fill-none stroke-current transition group-open:rotate-180" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="absolute end-0 top-full z-50 mt-2 w-40 rounded-lg border border-zinc-100 bg-white py-1 shadow-lg">
            @foreach ($languages as $language)
                <a href="{{ request()->fullUrlWithQuery(['lang' => $language->code]) }}" lang="{{ $language->code }}"
                    class="block truncate px-3.5 py-2 text-sm hover:bg-zinc-50 {{ $language->code === $currentLocale ? 'font-bold text-zinc-900' : 'font-medium text-zinc-600' }}">{{ $language->native_name ?: $language->name }}</a>
            @endforeach
        </div>
    </details>
@endif
