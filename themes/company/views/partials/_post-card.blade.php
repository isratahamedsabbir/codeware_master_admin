@php
    $url = \App\Support\UrlStructure::url('post', $post->slug);
    $body = is_array($post->description) ? ($post->description[app()->getLocale()] ?? reset($post->description)) : $post->description;
    $excerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $body)))), 120);
@endphp
<article class="group relative overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm transition hover:shadow-md">
    @include('partials._admin-record-edit-link', ['url' => route('admin.posts.edit', $post->id), 'label' => 'Edit post'])
    <div class="aspect-[16/10] overflow-hidden bg-zinc-100">
        @if (filled($post->featured_image))
            <img src="{{ $post->featured_image }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @endif
    </div>
    <div class="p-5">
        @if ($post->published_at)<time class="text-xs text-zinc-500" datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->toDisplay() }}</time>@endif
        <h3 class="mt-1 text-lg font-semibold leading-snug text-zinc-900"><a href="{{ $url }}" class="after:absolute after:inset-0 after:content-['']" {!! \App\Support\SiteEditor::postTitle($post) !!}>{{ $post->title }}</a></h3>
        @if ($excerpt !== '')<p class="mt-2 text-sm text-zinc-600">{{ $excerpt }}</p>@endif
    </div>
</article>
