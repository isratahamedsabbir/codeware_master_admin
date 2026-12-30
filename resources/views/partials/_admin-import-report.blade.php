{{-- The last import's outcome, inside the CSV import modal. --}}
@if ($importState === 'failed')
    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
        Import failed: {{ $importMessage }}
    </div>
@elseif ($importState === 'done' && $importResult)
    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 space-y-2 text-sm">
        <p class="font-medium text-zinc-700">
            Last import: {{ $importResult['created'] }} created &middot;
            {{ $importResult['updated'] }} updated &middot;
            {{ $importResult['skipped'] }} skipped
        </p>

        @if ($importFailedUrl)
            <a href="{{ $importFailedUrl }}" class="text-xs font-medium text-indigo-600 hover:underline">
                Download failed rows (fix them and upload again)
            </a>
        @endif

        @foreach ([
            ['failed_checks', 'Failed the check after import', 'text-rose-700'],
            ['warnings', 'Warnings', 'text-amber-700'],
            ['errors', 'Skipped rows', 'text-rose-700'],
        ] as [$key, $title, $color])
            @if (count($importResult[$key]))
                <div class="{{ $color }}">
                    <p class="text-xs font-semibold uppercase tracking-wide">{{ $title }}</p>
                    <ul class="mt-1 max-h-40 overflow-y-auto list-disc pl-4 space-y-1 text-xs">
                        @foreach ($importResult[$key] as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </div>
@endif
