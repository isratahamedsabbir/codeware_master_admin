{{-- One project or case study card. Expects $item (App\Models\PortfolioItem). The title link covers the whole card. --}}
@php
    $url = $item->isCaseStudy() ? route('portfolio.case-study', $item->slug) : route('portfolio.project', $item->slug);
@endphp
<article class="group relative overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm transition hover:shadow-lg">
    @include('partials._admin-record-edit-link', ['url' => $item->isCaseStudy() ? route('admin.portfolio.case-studies.edit', $item->id) : route('admin.portfolio.projects.edit', $item->id), 'label' => $item->isCaseStudy() ? 'Edit case study' : 'Edit project'])
    <div class="aspect-[16/10] overflow-hidden bg-zinc-100">
        @if (filled($item->featured_image))
            <img src="{{ $item->featured_image }}" alt="" loading="lazy" decoding="async" width="640" height="400" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex h-full items-center justify-center text-4xl font-bold text-zinc-300">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) $item->title, 0, 1)) }}</div>
        @endif
    </div>
    <div class="p-5">
        @if (filled($item->category))
            <p class="text-xs font-bold uppercase tracking-wider" style="color: var(--co-accent)">{{ $item->category }}</p>
        @endif
        <h3 class="mt-1 text-lg font-semibold text-zinc-900"><a href="{{ $url }}" class="after:absolute after:inset-0 after:content-['']">{{ $item->title }}</a></h3>
        @if (filled($item->summary))
            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-zinc-600">{{ $item->summary }}</p>
        @endif
        @if (filled($item->client))
            <p class="mt-3 text-xs text-zinc-500">{{ $item->client }}</p>
        @endif
    </div>
</article>
