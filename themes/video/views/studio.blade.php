<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    {{-- A private page: no SEO meta, never indexed. --}}
    @include('partials._seo-meta-error')
    @include('partials._custom-code-head')
    @include('theme-video::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-900 antialiased">
@include('partials._custom-code-body-open')

@include('theme-video::partials._header')

@php
    $user = auth()->user();
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) $user->name, 0, 1));
    $stat = fn ($n) => number_format((int) $n);
@endphp

<main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
    <div class="flex flex-wrap items-center gap-4">
        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full text-2xl font-bold text-white" style="background: var(--vd-accent)">{{ $initial }}</span>
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-2xl font-bold">{{ $user->name }}</h1>
            <p class="truncate text-sm text-zinc-500">{{ $user->email }}</p>
        </div>
        <a href="{{ route('studio.upload') }}" class="rounded-full px-5 py-2.5 text-sm font-semibold text-white" style="background: var(--vd-accent)">+ {{ __('Upload video') }}</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-full border border-zinc-300 px-4 py-2.5 text-sm font-semibold hover:bg-zinc-100">{{ __('Log out') }}</button>
        </form>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([[__('Videos'), $totals['videos']], [__('Published'), $totals['published']], [__('Total views'), $totals['views']], [__('Comments'), $totals['comments']]] as [$label, $value])
            <div class="rounded-xl bg-zinc-100 p-4">
                <dt class="text-xs font-medium text-zinc-500">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-bold">{{ $stat($value) }}</dd>
            </div>
        @endforeach
    </dl>

    <h2 class="mt-10 text-lg font-semibold">{{ __('My videos') }}</h2>

    @if ($videos->isEmpty())
        <p class="mt-4 rounded-xl border border-dashed border-zinc-300 py-14 text-center text-zinc-500">{{ __('You have not uploaded anything yet.') }}</p>
    @else
        <ul class="mt-4 divide-y divide-zinc-200 rounded-xl border border-zinc-200">
            @foreach ($videos as $video)
                @php $live = $video->status === 'active'; @endphp
                <li class="flex flex-wrap items-center gap-4 p-3 sm:flex-nowrap">
                    <div class="aspect-video w-36 shrink-0 overflow-hidden rounded-lg bg-zinc-200 sm:w-44">
                        @if (filled($video->featured_image))
                            <img src="{{ $video->featured_image }}" alt="" loading="lazy" class="h-full w-full object-cover">
                        @elseif (filled($video->video_path))
                            <video src="{{ $video->video_url }}#t=0.5" preload="metadata" muted playsinline class="h-full w-full object-cover"></video>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-2 font-semibold">{{ $video->title }}</p>
                        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500">
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $live ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ $live ? __('Published') : __('Pending review') }}</span>
                            <span>{{ trans_choice(':count view|:count views', (int) $video->views, ['count' => $stat($video->views)]) }}</span>
                            <span>{{ trans_choice(':count comment|:count comments', (int) $video->comments_count, ['count' => $stat($video->comments_count)]) }}</span>
                            <span>{{ $video->created_at->diffForHumans() }}</span>
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-3 text-sm font-semibold">
                        @if ($live)
                            <a href="{{ \App\Support\UrlStructure::url('post', $video->slug) }}" class="text-blue-700 hover:underline">{{ __('Watch') }}</a>
                        @endif
                        <a href="{{ route('studio.edit', $video->id) }}" class="hover:underline">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('studio.destroy', $video->id) }}" onsubmit="return confirm('{{ __('Delete this video?') }}')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline">{{ __('Delete') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $videos->links() }}</div>
    @endif
</main>

@include('theme-video::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
