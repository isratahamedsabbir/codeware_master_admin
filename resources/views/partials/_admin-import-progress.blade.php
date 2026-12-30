{{-- A pending CSV import, shown on the list page; the report itself lives in the modal (App\Concerns\ImportsCsv). --}}
@if (in_array($importState, ['queued', 'running'], true))
    <div wire:key="import-pending" wire:poll.3s="refreshImport" role="status"
        class="mx-4 mt-4 flex items-center gap-3 rounded-lg border border-indigo-200 bg-indigo-50 p-3 text-sm text-indigo-800">
        <flux:icon.loading class="w-5 h-5 shrink-0" />
        <div>
            <p class="font-medium">{{ $importState === 'queued' ? 'Import is waiting in the queue…' : 'Importing…' }}</p>
            <p class="text-xs text-indigo-600">{{ $importProgress }}{{ $importProgress ? ' · ' : '' }}You can keep working; a notification arrives when it finishes.</p>
        </div>
    </div>
@endif
