@if ($testimonials->isNotEmpty())
    <section id="testimonials" class="bg-zinc-50 px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('Testimonials'), 'title' => __('What our clients say')])

            <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimonials as $item)
                    <figure class="flex flex-col rounded-2xl bg-white p-6 shadow-sm ring-1 ring-zinc-200">
                        <span class="text-4xl font-serif leading-none" style="color: var(--co-accent)" aria-hidden="true">“</span>
                        <blockquote class="flex-1 text-sm leading-relaxed text-zinc-700">{{ $item['quote'] }}</blockquote>
                        <figcaption class="mt-5 border-t border-zinc-100 pt-4">
                            @if (filled($item['author'] ?? ''))<p class="font-semibold text-zinc-900">{{ $item['author'] }}</p>@endif
                            @if (filled($item['role'] ?? ''))<p class="text-xs text-zinc-500">{{ $item['role'] }}</p>@endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif
