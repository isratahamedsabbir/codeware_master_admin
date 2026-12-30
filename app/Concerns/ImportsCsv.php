<?php

namespace App\Concerns;

use App\Jobs\ImportCsvFile;
use App\Services\Import\CsvImporter;
use App\Support\ImportStatus;
use Livewire\WithFileUploads;

/**
 * Adds the "Import CSV" modal plumbing to an admin list component.
 *
 * The screen supplies three tiny pieces: the importer that knows the model
 * (PostCsvImporter / ProductCsvImporter), the modal's name and the noun used in
 * the result toast. Everything else — upload validation, the tally, closing on
 * success — lives here; the rows themselves are imported by ImportCsvFile so Posts and Products behave
 * identically.
 */
trait ImportsCsv
{
    use WithFileUploads;

    /** The uploaded CSV, held in Livewire's temporary upload directory until imported. */
    public $importFile = null;

    /** Whether rows matching an existing ID/slug/SKU should overwrite it. */
    public bool $importUpdateExisting = false;

    /**
     * Whether the modal's body should be rendered. The body is left out while
     * the modal is closed so its form controls do not appear in the page (and
     * confuse things like the bulk-selection "no checkboxes yet" state); the
     * modal shell itself is always mounted so Flux can open it on demand.
     */
    public bool $importModalOpen = false;

    /**
     * The last import's tally, shown in the modal when it is reopened. Null until one has run.
     *
     * @var array{created: int, updated: int, skipped: int, errors: list<string>, warnings: list<string>, verified: int, failed_checks: list<string>}|null
     */
    public ?array $importResult = null;

    /** queued, running, done, failed — or null when nothing is pending. */
    public ?string $importState = null;

    public ?string $importMessage = null;

    abstract protected function csvImporter(): CsvImporter;

    abstract protected function importModalName(): string;

    abstract protected function importEntityLabel(): string;

    /** An import outlives the page: a reload picks its progress or report back up. */
    public function mountImportsCsv(): void
    {
        $this->loadImportStatus();
    }

    public function openImport(): void
    {
        $this->importFile = null;
        $this->importUpdateExisting = false;
        $this->importModalOpen = true;
        $this->resetValidation();
        $this->refreshImport();

        $this->dispatch('open-modal', name: $this->importModalName());
    }

    public function closeImport(): void
    {
        // A finished report has been seen; a pending import keeps its status.
        if (in_array($this->importState, ['done', 'failed'], true)) {
            ImportStatus::forget($this->csvImporter()::class, (int) auth()->id());

            $this->importResult = null;
            $this->importState = null;
            $this->importMessage = null;
        }

        $this->importFile = null;
        $this->importUpdateExisting = false;
        $this->importModalOpen = false;
        $this->resetValidation();

        $this->dispatch('close-modal', name: $this->importModalName());
    }

    public function importCsv(): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'extensions:csv,txt', 'max:10240'],
        ], [], ['importFile' => 'CSV file']);

        $importer = $this->csvImporter()::class;
        $userId = (int) auth()->id();

        if (in_array(ImportStatus::get($importer, $userId)['state'] ?? null, ['queued', 'running'], true)) {
            $this->dispatch('notify', type: 'error', message: 'An import is already running. Wait for it to finish.');

            return;
        }

        $path = $this->importFile->store('csv-imports', 'local');

        ImportStatus::put($importer, $userId, 'queued');

        ImportCsvFile::dispatch(
            $importer,
            $path,
            $this->importUpdateExisting,
            $userId,
            ucfirst($this->importEntityLabel()),
            (string) request()->header('Referer', url('/')),
        );

        // The job runs on the queue, so there is nothing to wait for in the
        // modal: close it and let the list page show the progress.
        $this->importState = null;
        $this->closeImport();
        $this->refreshImport();

        if (in_array($this->importState, ['queued', 'running'], true)) {
            $this->dispatch('notify', message: 'File uploaded. Import started; you can keep working.');
        }
    }

    /** Picks up where the queued import stands; the list page polls this. */
    public function refreshImport(): void
    {
        $wasFinished = in_array($this->importState, ['done', 'failed'], true);

        $this->loadImportStatus();

        if ($wasFinished) {
            return;
        }

        if ($this->importState === 'failed') {
            $this->dispatch('notify', type: 'error', message: 'Import failed: '.$this->importMessage);
        }

        if ($this->importState === 'done') {
            $result = $this->importResult;
            $summary = "{$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped";

            $notes = count($result['warnings']) + count($result['errors']) + count($result['failed_checks']);
            $details = $notes ? ' Open Import CSV to see '.$notes.' note(s).' : '';

            $this->dispatch('notify', message: ucfirst($this->importEntityLabel()).' import finished: '.$summary.'.'.$details);
        }
    }

    private function loadImportStatus(): void
    {
        $status = ImportStatus::get($this->csvImporter()::class, (int) auth()->id());

        $this->importState = $status['state'] ?? null;
        $this->importResult = $status['result'] ?? null;
        $this->importMessage = $status['message'] ?? null;
    }
}
