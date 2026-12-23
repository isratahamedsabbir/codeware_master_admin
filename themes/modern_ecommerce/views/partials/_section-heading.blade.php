{{--
    The heading of a home-page section: an uppercase title with the accent underline, an optional
    one-line subtitle, and an optional "View all" link on the right.
    $title, $titleAttr (SiteEditor markers), $subtitle, $viewAll (url)
--}}
<div class="mb-7 flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
        <h2 class="relative pb-2.5 text-[1.35rem] font-extrabold uppercase tracking-tight text-[#1a1a1a] sm:text-[1.6rem]">
            <span {!! $titleAttr ?? '' !!}>{{ $title }}</span>
            <span class="absolute bottom-0 left-0 h-[3px] w-[50px]" style="background: var(--me-accent)"></span>
        </h2>
        @if (filled($subtitle ?? null))
            <p class="mt-3 text-sm font-medium text-gray-500">{{ $subtitle }}</p>
        @endif
    </div>
    @if (filled($viewAll ?? null))
        <a href="{{ $viewAll }}"
            class="group inline-flex items-center gap-1.5 pb-1 text-[0.7rem] font-bold uppercase tracking-widest text-gray-500 transition hover:text-[var(--me-accent)]">
            <span {!! \App\Support\SiteEditor::attr('theme_modern_ecommerce_view_all_label') !!}>{{ \App\Support\SiteEditor::text('modern_ecommerce', 'view_all_label', __('View all')) }}</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="transition group-hover:translate-x-1" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7" /></svg>
        </a>
    @endif
</div>
