{{--
    A slim breadcrumb trail for pages that carry their own heading (the big title banner,
    partials/_page-banner, is for pages that don't). $crumbs: the last one is the current page.
--}}
@php
    $crumbs = $crumbs ?? [['label' => __('Home'), 'url' => url('/')]];
@endphp

<nav aria-label="{{ __('Breadcrumb') }}" class="mb-6">
    <ol class="flex flex-wrap items-center gap-2 text-[0.7rem] font-bold uppercase tracking-widest text-gray-400">
        @foreach ($crumbs as $crumb)
            <li class="flex min-w-0 items-center gap-2">
                @if (! $loop->last)
                    @if (filled($crumb['url'] ?? null))
                        <a href="{{ $crumb['url'] }}" class="transition-colors hover:text-[var(--me-accent)]">{{ $crumb['label'] }}</a>
                    @else
                        <span>{{ $crumb['label'] }}</span>
                    @endif
                    <span aria-hidden="true">/</span>
                @else
                    <span aria-current="page" class="line-clamp-1 text-gray-800">{{ $crumb['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
