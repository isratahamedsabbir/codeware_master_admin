{{-- Button row of the CSV import modal, with a loader for the upload and the hand-off to the queue. --}}
@php($importPending = in_array($importState, ['queued', 'running'], true))

@if ($importPending)
    <p class="text-xs text-amber-700">An import is still in progress. You can start another once it finishes.</p>
@endif

<div wire:loading.flex wire:target="importFile,importCsv" role="status" class="items-center gap-2 text-sm text-zinc-600">
    <flux:icon.loading class="w-4 h-4" />
    <span wire:loading wire:target="importFile">Uploading file&hellip;</span>
    <span wire:loading wire:target="importCsv">Starting import&hellip;</span>
</div>

<div class="flex items-center gap-2 pt-1">
    <flux:button size="sm" variant="primary" wire:click="importCsv" :disabled="$importPending"
        wire:loading.attr="disabled" wire:target="importFile,importCsv">
        Import
    </flux:button>
    <flux:modal.close>
        <flux:button size="sm" variant="ghost" wire:click="closeImport">Close</flux:button>
    </flux:modal.close>
</div>
