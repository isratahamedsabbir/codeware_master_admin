@if ($latestPosts->isNotEmpty())
    <section id="news" class="co-section">
        <div class="co-wrap">
            <div class="flex flex-wrap items-end justify-between gap-6">
                @include('theme-company::partials._heading', ['key' => 'news', 'eyebrow' => __('News'), 'title' => __('Latest from the blog')])
                <a href="{{ route('blog') }}" class="co-btn co-btn-line">{{ __('All news') }} @include('theme-company::partials._arrow')</a>
            </div>

            <div class="mt-12 grid gap-7 md:grid-cols-3">
                @foreach ($latestPosts as $post)
                    @include('theme-company::partials._post-card', ['post' => $post])
                @endforeach
            </div>
        </div>
    </section>
@endif
