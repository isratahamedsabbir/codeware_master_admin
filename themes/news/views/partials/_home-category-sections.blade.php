{{--
    Home page — one block per category.
    Included by views/index.blade.php, which prepares $lead, $secondary, $latest and
    $sections from NewsFeed::front().
--}}
        @foreach ($sections as $category)
            <section class="mt-12 border-t-2 pt-4" style="border-top-color: var(--nw-accent)">
                <div class="flex items-baseline justify-between">
                    <h2 class="nw-serif text-2xl font-bold text-zinc-900" {!! \App\Support\SiteEditor::categoryName($category) !!}>{{ $category->name }}</h2>
                    <a href="{{ route('blog', ['category' => $category->page->slug]) }}" class="text-sm font-semibold hover:underline" style="color: var(--nw-accent)"><span {!! \App\Support\SiteEditor::attr('theme_news_more_label') !!}>{{ \App\Support\SiteEditor::text('news', 'more_label', __('More')) }}</span> &rarr;</a>
                </div>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($category->latestPosts as $post)
                        @include('theme-news::partials._post-card', ['post' => $post, 'variant' => 'card'])
                    @endforeach
                </div>
            </section>
        @endforeach
