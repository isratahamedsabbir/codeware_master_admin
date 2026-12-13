{{--
    Home page — the featured categories, each with its product row, and the advertisement banner rows between them.
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares ($heroSlides, $homeCategories, $sections, …) are in scope here.
--}}
    @if ($homeCategories->isNotEmpty())
        @foreach ($homeCategories as $category)
            @continue($category->products->isEmpty())
            @include('theme-classic_ecommerce::partials._advertisement-row', ['firstSlot' => 2 * ($shown = ($shown ?? -1) + 1)])
            <section class="mx-auto w-full min-w-0 max-w-7xl px-4 pt-10 sm:px-6" x-data="{
                overflow: false,
                update() { this.overflow = this.$refs.track.scrollWidth > this.$refs.track.clientWidth + 1; },
                slide(direction) {
                    const track = this.$refs.track;
                    const card = track.firstElementChild;
                    if (!card) return;
                    const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
                    track.scrollBy({ left: (card.getBoundingClientRect().width + gap) * 2 * direction, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                },
            }" x-init="$nextTick(() => { update(); new ResizeObserver(() => update()).observe($refs.track); })">
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="min-w-0">
                            <h2 class="truncate text-xl font-bold tracking-tight text-sf-text capitalize md:text-2xl">{{ $category->name }}</h2>
                            <span class="mt-2 block h-1 w-12 rounded-full bg-brand"></span>
                        </div>
                        <a href="{{ route('shop', ['category' => $category->slug]) }}" class="shrink-0 text-xs font-semibold text-brand transition hover:underline">
                            {{ __('View all') }}
                        </a>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <div class="flex gap-2" x-cloak x-show="overflow">
                            <button type="button" @click="slide(-1)" aria-label="{{ __('Previous products') }}"
                                class="flex h-9 w-9 items-center justify-center rounded-full border border-zinc-200 bg-white text-brand shadow-sm transition hover:border-brand hover:bg-brand hover:text-white">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 15.71a1 1 0 0 1-1.42 0l-5-5a1 1 0 0 1 0-1.42l5-5a1 1 0 1 1 1.42 1.42L8.5 10l4.29 4.29a1 1 0 0 1 0 1.42Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" @click="slide(1)" aria-label="{{ __('Next products') }}"
                                class="flex h-9 w-9 items-center justify-center rounded-full border border-zinc-200 bg-white text-brand shadow-sm transition hover:border-brand hover:bg-brand hover:text-white">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 4.29a1 1 0 0 1 1.42 0l5 5a1 1 0 0 1 0 1.42l-5 5a1 1 0 1 1-1.42-1.42L11.5 10 7.21 5.71a1 1 0 0 1 0-1.42Z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                <div x-ref="track" class="no-scrollbar grid w-full min-w-0 grid-flow-col auto-cols-[calc(50%_-_6px)] gap-3 overflow-x-auto overscroll-x-contain scroll-smooth pb-1 sm:auto-cols-[calc(33.333333%_-_8px)] md:auto-cols-[calc(25%_-_12px)] md:gap-4 xl:auto-cols-[calc(20%_-_12.8px)]">
                    @foreach ($category->products as $product)
                        @include('theme-classic_ecommerce::partials._product-card', ['product' => $product])
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif

    {{-- Banner rows the category sections did not use (more ads than sections, or no sections at all). --}}
    @php
        $usedRows = ($shown ?? -1) + 1;
        $leftoverRows = max(\App\Support\HomeAdSlots::rows(), \App\Support\SiteEditor::active(request()) ? 1 : 0);
    @endphp
    @for ($row = $usedRows; $row < $leftoverRows; $row++)
        @include('theme-classic_ecommerce::partials._advertisement-row', ['firstSlot' => 2 * $row])
    @endfor
