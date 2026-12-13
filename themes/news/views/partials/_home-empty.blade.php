{{--
    Home page — shown when there are no published posts.
    Included by views/index.blade.php, which prepares $lead, $secondary, $latest and
    $sections from NewsFeed::front().
--}}
        <section class="py-24 text-center">
            <h1 class="nw-serif text-3xl font-bold text-zinc-900">{{ __('No stories yet') }}</h1>
            <p class="mt-3 text-zinc-500">{{ __('Published posts will appear here.') }}</p>
        </section>
