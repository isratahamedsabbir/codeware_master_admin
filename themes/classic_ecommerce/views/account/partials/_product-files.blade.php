{{-- A bought digital product's files, each with View (opens in the browser — plays video) and Download. --}}
<ul class="mt-3 space-y-2">
    @foreach ($product->files as $file)
        <li class="flex flex-col gap-2 rounded-lg bg-zinc-50 px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
            <span class="min-w-0 truncate text-sm text-zinc-700">
                <span class="mr-2 rounded bg-white px-1.5 py-0.5 text-xs font-semibold text-zinc-500 ring-1 ring-zinc-200">{{ $file->kind() }}</span>{{ $file->name }}
                <span class="text-xs text-zinc-400">({{ $file->sizeLabel() }})</span>
            </span>
            <span class="flex shrink-0 gap-2">
                <a href="{{ route('downloads.view', [$product->id, $file->id]) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center rounded-full border border-brand px-3 py-1 text-xs font-semibold text-brand hover:bg-brand/10">{{ $file->isVideo() ? __('Watch') : __('View') }}</a>
                <a href="{{ route('downloads.file', [$product->id, $file->id]) }}"
                    class="inline-flex items-center rounded-full bg-sf-button px-3 py-1 text-xs font-semibold text-sf-button-text hover:opacity-90">{{ __('Download') }}</a>
            </span>
        </li>
    @endforeach
</ul>
