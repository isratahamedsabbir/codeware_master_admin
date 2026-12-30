<?php

namespace App\Jobs;

use App\Notifications\AdminAlert;
use App\Services\Import\CsvImporter;
use App\Support\AdminActivity;
use App\Support\ImportStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Runs one "Import CSV" upload on the queue (default priority, so emails go
 * first). Progress and the final report are kept in ImportStatus, which the
 * list screen polls; the admin also gets a bell notification.
 *
 * Never retried: a second run would import the rows twice.
 */
class ImportCsvFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /** Must stay below the queue connection's retry_after. */
    public int $timeout = 3600;

    /**
     * @param  class-string<CsvImporter>  $importer
     */
    public function __construct(
        public string $importer,
        public string $path,
        public bool $updateExisting,
        public int $userId,
        public string $label,
        public string $link,
    ) {}

    public function handle(): void
    {
        ImportStatus::put($this->importer, $this->userId, 'running');

        // Models stamp the signed-in user (revisions, created_by).
        Auth::onceUsingId($this->userId);

        try {
            $result = app($this->importer)->import(
                Storage::disk('local')->path($this->path),
                $this->updateExisting,
                $this->userId,
            );
        } catch (Throwable $e) {
            $this->failed($e);
            report($e);

            return;
        }

        Storage::disk('local')->delete($this->path);
        ImportStatus::put($this->importer, $this->userId, 'done', $result);

        $summary = "{$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped";
        $check = count($result['failed_checks']) === 0
            ? "{$result['verified']} verified"
            : count($result['failed_checks']).' failed the check';

        $warnings = count($result['warnings']);
        $notes = $warnings ? ", {$warnings} warning(s)" : '';

        AdminActivity::log('imported', "{$this->label}s imported: {$summary}, {$check}", $this->link, 'QUEUE', $this->userId);

        Auth::user()?->notify(new AdminAlert("{$this->label} import finished", "{$summary}, {$check}{$notes}.", $this->link, 'Import'));
    }

    public function failed(?Throwable $e): void
    {
        $message = $e?->getMessage() ?: 'The import stopped unexpectedly.';

        Storage::disk('local')->delete($this->path);
        ImportStatus::put($this->importer, $this->userId, 'failed', message: $message);

        Auth::onceUsingId($this->userId);
        Auth::user()?->notify(new AdminAlert("{$this->label} import failed", $message, $this->link, 'Import'));
    }
}
