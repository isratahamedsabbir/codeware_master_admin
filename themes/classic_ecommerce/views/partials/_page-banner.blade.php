{{--
    The one-line header at the top of every page but the home page: breadcrumb on
    the left, optional short note ($aside, plain text) on the right.
    $crumbs: the last one is the current page. $title becomes the page's hidden
    h1; pass 'tag' => 'p' when the page already has a visible h1 of its own.
--}}
<header class="flex flex-col gap-1 py-4 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between">
    @if (($tag ?? 'h1') === 'h1')
        <h1 class="sr-only">{{ $title }}</h1>
    @endif
    <nav class="min-w-0" aria-label="{{ __('Breadcrumb') }}">
        <ol class="flex flex-wrap items-center gap-2">
            @foreach ($crumbs as $crumb)
                <li class="flex min-w-0 items-center gap-2">
                    @if (! $loop->last)
                        @if (filled($crumb['url'] ?? null))
                            <a href="{{ $crumb['url'] }}" class="transition hover:text-brand">{{ $crumb['label'] }}</a>
                        @else
                            <span>{{ $crumb['label'] }}</span>
                        @endif
                        <span class="text-zinc-300" aria-hidden="true">/</span>
                    @else
                        <span aria-current="page" class="line-clamp-1 font-semibold text-sf-text">{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
    @if (filled($aside ?? null))
        <p>{{ $aside }}</p>
    @endif
</header>
