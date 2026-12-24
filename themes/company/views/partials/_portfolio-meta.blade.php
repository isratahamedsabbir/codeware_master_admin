{{-- Client / date / link strip under a project or case-study title. Expects $item. --}}
@php
    $meta = collect([
        [__('Client'), $item->client],
        [__('Completed'), $item->completed_on?->translatedFormat('F Y')],
    ])->filter(fn ($m) => filled($m[1]));
@endphp
@if ($meta->isNotEmpty() || filled($item->project_url))
    <dl class="mt-6 flex flex-wrap items-center gap-x-10 gap-y-3 border-y border-zinc-200 py-4 text-sm">
        @foreach ($meta as [$label, $value])
            <div><dt class="text-xs font-bold uppercase tracking-wider text-zinc-400">{{ $label }}</dt><dd class="mt-0.5 font-semibold text-zinc-900">{{ $value }}</dd></div>
        @endforeach
        @if (filled($item->project_url))
            <a href="{{ $item->project_url }}" target="_blank" rel="noopener" class="ml-auto rounded-full px-5 py-2 text-sm font-semibold text-white" style="background: var(--co-accent)">{{ __('Visit live site') }} ↗</a>
        @endif
    </dl>
@endif
