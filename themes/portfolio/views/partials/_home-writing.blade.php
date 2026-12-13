{{--
    Home page — writing, last on the page above the footer.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Writing, last on the page and directly above the footer. It reads as
             the natural thing to do next after "Get in touch" � the same order a
             visitor moves in � and a blog buried mid-page under six earlier
             sections is a section nobody scrolls to.

             The whole section is conditional, unlike #services above. Nothing
             links to this anchor, so an empty blog has nothing to dead-end: the
             heading "Writing" over zero posts is exactly the gap-advertising the
             services section avoids, and a portfolio owner who has not written
             anything should not be shown an empty shelf for it. --}}
        @if ($latestPosts->isNotEmpty())
            <section id="writing" class="border-t border-(--pf-border) pf-section-alt px-6 py-16 sm:py-20">
                <div class="mx-auto max-w-6xl">
                    <div data-pf-reveal class="max-w-2xl">
                        <span class="pf-eyebrow pf-mono"{!! $edit('theme_portfolio_section_writing_eyebrow') !!}>{{ $copy['writing']['eyebrow'] }}</span>
                        <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl"{!! $edit('theme_portfolio_section_writing_title') !!}>{{ $copy['writing']['title'] }}</h2>
                        <p class="mt-4 text-(--pf-text-muted)"{!! $edit('theme_portfolio_section_writing_subtitle') !!}>{{ $copy['writing']['subtitle'] }}</p>
                    </div>

                    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($latestPosts as $index => $post)
                            {{-- A post's slug lives on its paired Page, not on the Post
                                 row � same arrangement as products, and why
                                 RendersBlog::post() resolves by
                                 $post->page->slug. Post::slug() is that accessor,
                                 so the link below is the post's real URL. The query
                                 requires a page, so it is never null here. Title,
                                 description and featured_image are the Post's own
                                 columns; only the slug is borrowed. --}}
                            <a data-pf-reveal href="{{ \App\Support\UrlStructure::url('post', $post->slug) }}"
                                class="pf-card pf-card-hover pf-card-rail group flex flex-col rounded-2xl p-6"
                                style="--pf-reveal-delay: {{ $index * 70 }}ms">
                                @if (filled($post->featured_image))
                                    <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" width="400" height="160"
                                        class="mb-5 h-40 w-full rounded-xl object-cover" loading="lazy" decoding="async">
                                @endif

                                <p class="pf-mono text-[11px] text-(--pf-text-muted)">
                                    <time datetime="{{ $post->published_at?->toDateString() }}">
                                        {{ $post->published_at?->toDisplay() }}
                                    </time>
                                </p>

                                <h3 class="pf-heading mt-3 text-base font-semibold group-hover:text-(--pf-primary)">
                                    {{ $post->title }}
                                </h3>

                                @if (filled($post->description))
                                    {{-- The teaser is plain text on purpose: description is
                                         stored as rich HTML for the post page, and a
                                         stripped-down preview of a formatted block
                                         tends to arrive mid-tag. Clamped, not escaped
                                         away, so links inside it still work. --}}
                                    <div class="pf-prose mt-2.5 line-clamp-3 text-sm leading-relaxed text-(--pf-text-muted)">
                                        @richtext($post->description)
                                    </div>
                                @endif
                            </a>
                        @endforeach
                    </div>

                    {{-- The three above are a sample, not the archive � so the link
                         out is not optional decoration but the only route to the
                         rest. --}}
                    <div class="mt-12">
                        <a href="{{ route('blog') }}" class="pf-btn pf-btn-outline">
                            {{ __('Read the blog') }}
                        </a>
                    </div>
                </div>
            </section>
        @endif
