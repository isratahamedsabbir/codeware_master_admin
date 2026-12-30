@if (in_array($importState, ['queued', 'running'], true))
    <div wire:poll.3s="refreshImport" class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-sm text-zinc-600">
        {{ $importState === 'queued' ? 'Waiting in the queue…' : 'Importing…' }}
        You may close this window; a notification arrives when it finishes.
    </div>
@endif

@if ($importState === 'failed')
    <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
        Import failed: {{ $importMessage }}
    </div>
@endif

@if ($importResult)
    @if (count($importResult['failed_checks']))
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
            <p class="font-semibold uppercase tracking-wide">Failed the check after import</p>
            <ul class="mt-1 list-disc pl-4 space-y-1">
                @foreach ($importResult['failed_checks'] as $failure)
                    <li>{{ $failure }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="text-xs text-emerald-700">{{ $importResult['verified'] }} row(s) checked and verified.</p>
    @endif
@endif
