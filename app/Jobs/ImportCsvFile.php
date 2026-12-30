<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsDataTransfer;
use App\Models\DataTransfer;
use App\Notifications\AdminAlert;
use App\Services\Import\CsvImporter;
use App\Support\AdminActivity;
use App\Support\CsvFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Imports one upload, CHUNK rows per job, then queues itself for the rest, so a
 * big sheet never hits the job timeout and emails can go out in between.
 *
 * Safe to retry: each row and the "processed_rows" pointer are saved in the
 * same database transaction, so a second attempt resumes after the last row.
 */
class ImportCsvFile implements ShouldQueue
{
    use Queueable, RunsDataTransfer;

    public const CHUNK = 200;

    public int $tries = 3;

    /** Must stay below the queue connection's retry_after. */
    public int $timeout = 600;

    public function __construct(public int $transferId) {}

    public function handle(): void
    {
        $transfer = DataTransfer::find($this->transferId);

        // Cancelled or deleted while it waited.
        if (! $transfer?->isActive()) {
            return;
        }

        $this->actingAs($transfer->user_id, function () use ($transfer) {
            try {
                $this->importChunk($transfer);
            } catch (Throwable $e) {
                // A file that cannot be read will not read better next time.
                report($e);
                $this->failed($e);
            }
        });
    }

    private function importChunk(DataTransfer $transfer): void
    {
        /** @var CsvImporter $importer */
        $importer = app($transfer->handler);
        $path = Storage::disk('local')->path($transfer->source_path);

        if ($transfer->total_rows === null) {
            $total = 0;

            foreach (CsvFile::rows($path) as $row) {
                if ($total++ === 0) {
                    $importer->assertColumns($row);
                }
            }

            $transfer->update(['total_rows' => $total, 'result' => $this->emptyResult()]);
        }

        $transfer->update(['status' => 'running']);

        $start = $transfer->processed_rows;
        $index = 0;
        $checks = [];

        foreach (CsvFile::rows($path) as $line => $row) {
            if ($index++ < $start) {
                continue;
            }

            if ($index > $start + self::CHUNK) {
                break;
            }

            if ($index % 20 === 0 && ! $this->stillWanted($transfer)) {
                return;
            }

            if ($check = $this->importRow($transfer, $importer, $line, $row)) {
                $checks[$line] = $check;
            }
        }

        $this->verify($transfer, $importer, $checks);

        if (! $this->stillWanted($transfer)) {
            return;
        }

        if ($transfer->processed_rows < $transfer->total_rows) {
            self::dispatch($transfer->id);

            return;
        }

        $this->finish($transfer);
    }

    /**
     * @param  array<string, string>  $row
     * @return array{0: Model, 1: array<string, mixed>}|null what to verify
     */
    private function importRow(DataTransfer $transfer, CsvImporter $importer, int $line, array $row): ?array
    {
        try {
            // All or nothing: a row that fails half way leaves no record behind.
            return DB::transaction(function () use ($transfer, $importer, $line, $row) {
                $outcome = $importer->importRow($row, (bool) ($transfer->options['update_existing'] ?? false), $transfer->user_id);

                $result = $transfer->result;
                $result[$outcome['status']]++;

                foreach ($outcome['warnings'] ?? [] as $warning) {
                    $this->note($result, 'warnings', "Line {$line}: {$warning}");
                }

                $transfer->update(['result' => $result, 'processed_rows' => $transfer->processed_rows + 1]);

                return $outcome['check'] ?? null;
            });
        } catch (Throwable $e) {
            report($e);
            $transfer->refresh();

            $result = $transfer->result;
            $result['skipped']++;
            $this->note($result, 'errors', "Line {$line}: ".$e->getMessage());

            $this->keepFailedRow($transfer, $row, $e->getMessage());
            $transfer->update(['result' => $result, 'processed_rows' => $transfer->processed_rows + 1]);

            return null;
        }
    }

    /**
     * Strict check: read each record back from the database and compare it
     * with what the sheet asked for.
     *
     * @param  array<int, array{0: Model, 1: array<string, mixed>}>  $checks
     */
    private function verify(DataTransfer $transfer, CsvImporter $importer, array $checks): void
    {
        $result = $transfer->result;

        foreach ($checks as $line => [$model, $expected]) {
            $problems = $importer->verify($model, $expected);

            if ($problems === []) {
                $result['verified']++;
            } else {
                $this->note($result, 'failed_checks', "Line {$line}: ".implode('; ', $problems));
            }
        }

        $transfer->update(['result' => $result]);
    }

    private function finish(DataTransfer $transfer): void
    {
        $transfer->update(['status' => 'done', 'finished_at' => now()]);
        $transfer->deleteSource();

        $result = $transfer->result;
        $link = $transfer->options['link'] ?? null;

        $summary = "{$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped";
        $check = count($result['failed_checks']) === 0
            ? "{$result['verified']} verified"
            : count($result['failed_checks']).' failed the check';

        $warnings = count($result['warnings']);
        $notes = $warnings ? ", {$warnings} warning(s)" : '';

        AdminActivity::log('imported', "{$transfer->label}s imported: {$summary}, {$check}", $link, 'QUEUE', $transfer->user_id);

        $transfer->user?->notify(new AdminAlert("{$transfer->label} import finished", "{$summary}, {$check}{$notes}.", $link, 'Import'));
    }

    /**
     * The rows that did not go in, as a sheet that can be fixed and uploaded
     * again.
     *
     * @param  array<string, string>  $row
     */
    private function keepFailedRow(DataTransfer $transfer, array $row, string $error): void
    {
        $disk = Storage::disk('local');
        $path = $transfer->file_path ?? "data-transfers/failed-{$transfer->id}.csv";
        $isNew = ! $disk->exists($path);

        if ($isNew) {
            $disk->makeDirectory('data-transfers');
        }

        $handle = fopen($disk->path($path), 'a');

        if ($handle === false) {
            throw new RuntimeException('The failed rows file could not be written.');
        }

        if ($isNew) {
            fwrite($handle, "\xEF\xBB\xBF");
            CsvFile::write($handle, [...array_keys($row), 'error']);
        }

        CsvFile::write($handle, [...array_values($row), $error]);
        fclose($handle);

        if ($transfer->file_path === null) {
            $transfer->update(['file_path' => $path, 'file_name' => strtolower($transfer->label).'-failed-rows.csv']);
        }
    }

    private function stillWanted(DataTransfer $transfer): bool
    {
        return DataTransfer::whereKey($transfer->id)->value('status') !== 'cancelled';
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function note(array &$result, string $key, string $message): void
    {
        if (count($result[$key]) < CsvImporter::MAX_MESSAGES) {
            $result[$key][] = $message;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyResult(): array
    {
        return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [], 'warnings' => [], 'verified' => 0, 'failed_checks' => []];
    }
}
