@if ($latestPosts->isNotEmpty())
    <section id="news" class="bg-zinc-50 px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('News'), 'title' => __('Latest from the blog')])

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                @foreach ($latestPosts as $post)
                    @include('theme-company::partials._post-card', ['post' => $post])
                @endforeach
            </div>

            <p class="mt-10 text-center"><a href="{{ route('blog') }}" class="text-sm font-semibold hover:underline" style="color: var(--co-accent)">{{ __('All news') }} →</a></p>
        </div>
    </section>
@endif
