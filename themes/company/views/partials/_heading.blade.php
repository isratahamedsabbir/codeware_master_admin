{{-- Section heading. Expects $eyebrow, $title and optional $subtitle. --}}
<div class="mx-auto max-w-2xl text-center">
    <p class="text-xs font-bold uppercase tracking-widest" style="color: var(--co-accent)">{{ $eyebrow }}</p>
    <h2 class="mt-2 text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl">{{ $title }}</h2>
    @if (! empty($subtitle))
        <p class="mt-3 text-zinc-600">{{ $subtitle }}</p>
    @endif
</div>
