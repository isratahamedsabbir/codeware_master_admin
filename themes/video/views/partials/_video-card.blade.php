{{--
    One video. Expects $post and optional $variant: 'card' (thumbnail over title,
    default) or 'row' (small thumbnail beside the title, the watch page's up-next
    list). The title link is stretched over the whole card, so there is one tab
    stop per video.
--}}
@php
    $variant = $variant ?? 'card';
    $url = \App\Support\UrlStructure::url('post', $post->slug);
    $hasVideo = filled($post->video_path);
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) ($post->user?->name ?: $post->title), 0, 1));
@endphp

<article class="group relative {{ $variant === 'row' ? 'flex gap-2' : 'flex flex-col' }}">
    @include('partials._admin-record-edit-link', ['url' => route('admin.posts.edit', $post->id), 'label' => 'Edit video'])
    <div class="relative shrink-0 overflow-hidden rounded-xl bg-zinc-200 {{ $variant === 'row' ? 'aspect-video w-40 sm:w-44' : 'aspect-video w-full' }}">
        @if (filled($post->featured_image))
            <img src="{{ $post->featured_image }}" alt="" loading="lazy" decoding="async"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @elseif ($hasVideo)
            {{-- No thumbnail set: the browser shows the video's first frame. --}}
            <video src="{{ $post->video_url }}#t=0.5" preload="metadata" muted playsinline class="h-full w-full object-cover"></video>
        @else
            <div class="flex h-full w-full items-center justify-center text-3xl font-bold text-zinc-400">{{ $initial }}</div>
        @endif

        @if ($hasVideo)
            <span class="absolute bottom-1.5 right-1.5 flex items-center gap-1 rounded bg-black/80 px-1.5 py-0.5 text-[11px] font-semibold text-white">
                <svg viewBox="0 0 24 24" class="h-3 w-3 fill-current" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>{{ __('Video') }}
            </span>
        @endif
    </div>

    <div class="{{ $variant === 'row' ? 'min-w-0 flex-1' : 'mt-3 flex gap-3' }}">
        @if ($variant === 'card')
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white" style="background: var(--vd-accent)">{{ $initial }}</span>
        @endif

        <div class="min-w-0">
            <h3 class="line-clamp-2 text-[15px] font-semibold leading-snug text-zinc-900 {{ $variant === 'row' ? 'text-sm' : '' }}">
                <a href="{{ $url }}" class="after:absolute after:inset-0 after:content-['']" {!! \App\Support\SiteEditor::postTitle($post) !!}>{{ $post->title }}</a>
            </h3>
            <p class="mt-1 text-xs text-zinc-600">
                @if ($post->user?->name){{ $post->user->name }}<br>@endif
                {{ trans_choice(':count view|:count views', (int) $post->views, ['count' => number_format((int) $post->views)]) }}
                @if ($post->published_at) &middot; {{ $post->published_at->diffForHumans() }}@endif
            </p>
        </div>
    </div>
</article>
