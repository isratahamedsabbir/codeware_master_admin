{{--
    Home page — "Top Categories": the categories flagged "Top category" as a row of picture
    cards, sliding when they don't all fit. The picture is the category's icon
    (Admin → Categories); without one the card shows the name's first letter.
    Uses $topCategories from views/index.blade.php.
--}}
@if ($topCategories->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 pt-10 sm:px-6">
        @include('theme-classic_ecommerce::partials._section-heading', [
            'title' => \App\Support\SiteEditor::text('classic_ecommerce', 'top_categories_title', __('Top categories')),
            'titleAttr' => \App\Support\SiteEditor::attr('theme_classic_ecommerce_top_categories_title'),
            'subtitle' => \App\Support\SiteEditor::text('classic_ecommerce', 'top_categories_subtitle', __('Get your desired product from our top categories')),
        ])
        <div class="relative" x-data="{
                overflow: false,
                update() { this.overflow = this.$refs.track.scrollWidth > this.$refs.track.clientWidth + 1; },
                slide(direction) {
                    const track = this.$refs.track;
                    track.scrollBy({ left: track.clientWidth * 0.8 * direction, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                },
            }" x-init="$nextTick(() => { update(); new ResizeObserver(() => update()).observe($refs.track); })">
            <div x-ref="track" class="no-scrollbar grid grid-flow-col auto-cols-[calc(33.333333%_-_8px)] gap-3 overflow-x-auto overscroll-x-contain scroll-smooth py-1 sm:auto-cols-[calc(25%_-_9px)] md:auto-cols-[calc(16.666667%_-_13.333px)] md:gap-4 xl:auto-cols-[calc(12.5%_-_14px)]">
                @foreach ($topCategories as $category)
                    <div class="relative min-w-0">
                    @include('partials._admin-record-edit-link', ['url' => route('admin.categories.edit', $category->id), 'label' => 'Edit category'])
                    <a href="{{ route('shop', ['category' => $category->slug]) }}"
                        class="group flex h-full min-w-0 flex-col items-center gap-3 rounded-xl border border-zinc-200/80 bg-white px-2 py-4 text-center transition hover:border-brand/40 hover:shadow-md">
                        <span class="flex h-20 w-20 items-center justify-center overflow-hidden">
                            @if ($category->icon)
                                <img src="{{ $category->icon }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
                            @else
                                <span aria-hidden="true" class="flex h-16 w-16 items-center justify-center rounded-full bg-brand/10 text-2xl font-bold uppercase text-brand">{{ mb_substr($category->name, 0, 1) }}</span>
                            @endif
                        </span>
                        <span class="w-full truncate text-sm font-medium text-sf-text group-hover:text-brand">{{ $category->name }}</span>
                    </a>
                    </div>
                @endforeach
            </div>
            <button type="button" x-cloak x-show="overflow" @click="slide(-1)" aria-label="{{ __('Previous categories') }}"
                class="absolute -left-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200 bg-white text-lg text-brand shadow-sm transition hover:bg-brand hover:text-white">&lsaquo;</button>
            <button type="button" x-cloak x-show="overflow" @click="slide(1)" aria-label="{{ __('Next categories') }}"
                class="absolute -right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200 bg-white text-lg text-brand shadow-sm transition hover:bg-brand hover:text-white">&rsaquo;</button>
        </div>
    </section>
@endif
