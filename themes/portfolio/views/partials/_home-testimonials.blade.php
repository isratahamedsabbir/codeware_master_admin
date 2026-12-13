{{--
    Home page — testimonials.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Testimonials --}}
        {{-- The anchor is unconditional so a deep link and the footer nav item
             both still land somewhere; the block inside is what hides when there
             is nothing to show. --}}
        <section id="testimonials" class="{{ $testimonials->isNotEmpty() ? 'border-t border-(--pf-border) px-6 py-16 sm:py-20' : '' }}">
            @if ($testimonials->isNotEmpty())
                <div class="mx-auto max-w-6xl">
                    <div data-pf-reveal class="max-w-2xl">
                        <span class="pf-eyebrow pf-mono"{!! $edit('theme_portfolio_section_testimonials_eyebrow') !!}>{{ $copy['testimonials']['eyebrow'] }}</span>
                        <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl"{!! $edit('theme_portfolio_section_testimonials_title') !!}>{{ $copy['testimonials']['title'] }}</h2>
                        <p class="mt-4 text-(--pf-text-muted)"{!! $edit('theme_portfolio_section_testimonials_subtitle') !!}>{{ $copy['testimonials']['subtitle'] }}</p>
                    </div>

                    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3"{!! $editList('theme_portfolio_testimonials', 'testimonial', [$fT('quote', 'Quote', 'textarea'), $fT('name', 'Name'), $fT('role', 'Role / company'), $fT('rating', 'Rating (1-5)')], 12, ['quote' => 'What the client said about the work.', 'name' => 'Client name', 'role' => 'Role, Company', 'rating' => '5']) !!}>
                        @foreach ($testimonials as $index => $testimonial)
                            <figure data-pf-reveal{!! $editRow($testimonial['_i']) !!}
                                class="pf-card pf-card-hover pf-testimonial flex flex-col rounded-2xl p-6"
                                style="--pf-reveal-delay: {{ ($index % 3) * 90 }}ms">
                                {{-- Stars only when a rating was actually given: an
                                     empty rating row would read as a broken widget,
                                     which is worse than saying nothing. --}}
                                @if ($testimonial['rating'])
                                    <div class="flex gap-0.5 text-(--pf-primary)" role="img"
                                        aria-label="{{ $testimonial['rating'] }} out of 5">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <svg class="size-4 {{ $star <= $testimonial['rating'] ? '' : 'opacity-25' }}"
                                                viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M12 2l2.9 6.26 6.85.72-5.1 4.6 1.42 6.68L12 16.9l-6.07 3.36L7.35 13.6 2.25 8.98l6.85-.72L12 2z" />
                                            </svg>
                                        @endfor
                                    </div>
                                @endif

                                <blockquote class="mt-5 flex-1 text-sm leading-relaxed text-(--pf-text-muted)">
                                    &ldquo;<span{!! $edit('theme_portfolio_testimonials', $testimonial['_i'], 'quote') !!}>{{ $testimonial['quote'] }}</span>&rdquo;
                                </blockquote>

                                <figcaption class="mt-6 flex items-center gap-3 border-t border-(--pf-border) pt-5">
                                    <span class="pf-skill-mark" aria-hidden="true">
                                        {{ \Illuminate\Support\Str::of($testimonial['name'])->substr(0, 1)->upper() ?: '?' }}
                                    </span>
                                    <span class="min-w-0">
                                        @if (filled($testimonial['name']))
                                            <span class="pf-heading block text-sm font-semibold"{!! $edit('theme_portfolio_testimonials', $testimonial['_i'], 'name') !!}>{{ $testimonial['name'] }}</span>
                                        @endif
                                        @if (filled($testimonial['role']))
                                            <span class="mt-0.5 block truncate text-[11px] text-(--pf-text-muted)"{!! $edit('theme_portfolio_testimonials', $testimonial['_i'], 'role') !!}>{{ $testimonial['role'] }}</span>
                                        @endif
                                    </span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
