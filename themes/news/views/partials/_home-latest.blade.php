{{--
    Home page — the latest stories.
    Included by views/index.blade.php, which prepares $lead, $secondary, $latest and
    $sections from NewsFeed::front().
--}}
        @if ($latest->isNotEmpty())
            <section class="mt-12 border-t-2 border-zinc-900 pt-4">
                <div class="flex items-baseline justify-between">
                    <h2 class="nw-serif text-2xl font-bold text-zinc-900" {!! \App\Support\SiteEditor::attr('theme_news_latest_title') !!}>{{ \App\Support\SiteEditor::text('news', 'latest_title', __('Latest news')) }}</h2>
                    <a href="{{ route('blog') }}" class="text-sm font-semibold hover:underline" style="color: var(--nw-accent)"><span {!! \App\Support\SiteEditor::attr('theme_news_all_stories_label') !!}>{{ \App\Support\SiteEditor::text('news', 'all_stories_label', __('All stories')) }}</span> &rarr;</a>
                </div>
                <div class="mt-6 grid gap-x-10 gap-y-6 md:grid-cols-2">
                    @foreach ($latest as $post)
                        @include('theme-news::partials._post-card', ['post' => $post, 'variant' => 'row'])
                    @endforeach
                </div>
            </section>
        @endif
