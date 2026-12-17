{{-- A bought digital product's files, each with View (opens in the browser — plays video) and Download. --}}
<ul class="mt-3 space-y-2">
    @foreach ($product->files as $file)
        <li class="flex flex-col gap-2 rounded-xl bg-gray-50 px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
            <span class="min-w-0 truncate text-sm text-gray-700">
                <span class="mr-2 rounded bg-white px-1.5 py-0.5 text-xs font-bold text-gray-500 ring-1 ring-gray-200">{{ $file->kind() }}</span>{{ $file->name }}
                <span class="text-xs text-gray-400">({{ $file->sizeLabel() }})</span>
            </span>
            <span class="flex shrink-0 gap-2">
                <a href="{{ route('downloads.view', [$product->id, $file->id]) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center rounded-full border border-[var(--me-accent)] px-3 py-1 text-xs font-bold text-[var(--me-accent)] hover:bg-[var(--me-accent)]/10">{{ $file->isVideo() ? __('Watch') : __('View') }}</a>
                <a href="{{ route('downloads.file', [$product->id, $file->id]) }}"
                    class="inline-flex items-center rounded-full bg-[var(--me-accent)] px-3 py-1 text-xs font-bold text-white hover:opacity-90">{{ __('Download') }}</a>
            </span>
        </li>
    @endforeach
</ul>
