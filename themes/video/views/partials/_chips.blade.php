{{-- Category chips under the header. Expects $chips; $activeCategory is the current ?category slug. --}}
@php $activeCategory = (string) request()->query('category', ''); @endphp

@if ($chips->isNotEmpty())
    <nav aria-label="{{ __('Categories') }}" class="vd-chips -mx-4 flex gap-3 overflow-x-auto px-4 py-3 sm:mx-0 sm:px-0">
        <a href="{{ route('blog') }}" class="shrink-0 rounded-lg px-3.5 py-1.5 text-sm font-medium {{ $activeCategory === '' && ! request()->routeIs('home') ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-800 hover:bg-zinc-200' }}">{{ __('All') }}</a>
        @foreach ($chips as $chip)
            <a href="{{ route('blog', ['category' => $chip->page->slug]) }}"
                class="shrink-0 rounded-lg px-3.5 py-1.5 text-sm font-medium {{ $activeCategory === $chip->page->slug ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-800 hover:bg-zinc-200' }}">{{ $chip->name }}</a>
        @endforeach
    </nav>
@endif
