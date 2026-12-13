{{--
    Home page — the lead story, two more beside it and a column of headlines.
    Included by views/index.blade.php, which prepares $lead, $secondary, $latest and
    $sections from NewsFeed::front().
--}}
        {{-- Top of the page: the lead story, two more beside it, and a column of
             the next headlines. --}}
        <section class="grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @include('theme-news::partials._post-card', ['post' => $lead, 'variant' => 'lead'])
            </div>

            <div class="space-y-6 lg:border-l lg:border-zinc-200 lg:pl-8">
                @foreach ($secondary as $post)
                    @include('theme-news::partials._post-card', ['post' => $post, 'variant' => 'side'])
                    @unless ($loop->last)
                        <hr class="border-zinc-200">
                    @endunless
                @endforeach
            </div>
        </section>
