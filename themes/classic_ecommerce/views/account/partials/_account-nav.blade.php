@php
    $items = [
        [
            'label' => __('My Account'),
            'href' => route('account.dashboard'),
            'active' => request()->routeIs('account.dashboard'),
        ],
        [
            'label' => __('My Orders'),
            'href' => route('account.orders'),
            'active' => request()->routeIs('account.orders', 'account.orders.show'),
        ],
        [
            'label' => __('Profile'),
            'href' => route('account.profile'),
            'active' => request()->routeIs('account.profile'),
        ],
        [
            'label' => __('Change password'),
            'href' => route('account.password'),
            'active' => request()->routeIs('account.password'),
        ],
        [
            'label' => __('Delete account'),
            'href' => route('account.delete'),
            'active' => request()->routeIs('account.delete'),
        ],
    ];
@endphp

<aside class="shrink-0 lg:w-64 xl:w-72">
    <nav aria-label="{{ __('Account navigation') }}" class="flex flex-col gap-1.5 rounded-2xl border border-zinc-200 bg-white p-3 shadow-sm lg:sticky lg:top-6">
        <div class="mb-2 border-b border-zinc-100 px-3 pb-4 pt-2">
            <p class="text-xs font-bold uppercase tracking-wider text-zinc-400">{{ __('Account menu') }}</p>
            @auth
                <p class="mt-2 truncate text-sm font-semibold text-sf-heading">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</p>
                @if (auth()->user()->code)
                    <p class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-zinc-100 px-2 py-1 text-[11px] text-zinc-600" title="{{ __('Tell this ID at the shop counter to be found quickly') }}">{{ __('Customer ID') }} <span class="font-mono font-semibold text-zinc-800">{{ auth()->user()->code }}</span></p>
                @endif
            @endauth
        </div>
        @foreach ($items as $item)
            <a href="{{ $item['href'] }}"
                @if ($item['active']) aria-current="page" @endif
                class="rounded-xl px-3.5 py-3 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 {{ $item['active'] ? 'bg-sf-button text-sf-button-text shadow-sm' : 'text-zinc-700 hover:bg-zinc-50 hover:text-brand' }}">
                {{ $item['label'] }}
            </a>
        @endforeach

        <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-zinc-100 pt-3">
            @csrf
            <button type="submit"
                class="flex w-full items-center gap-2 rounded-xl px-3.5 py-3 text-left text-sm font-semibold text-red-600 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400 focus-visible:ring-offset-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                </svg>
                {{ __('Log out') }}
            </button>
        </form>
    </nav>
</aside>
