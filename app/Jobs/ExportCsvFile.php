<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsDataTransfer;
use App\Models\DataTransfer;
use App\Notifications\AdminAlert;
use App\Services\Export\CsvExporter;
use App\Support\AdminActivity;
use App\Support\CsvFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Writes one export to the private disk, reading the records in batches so
 * memory stays flat however big the table is. A retry rewrites the file.
 */
class ExportCsvFile implements ShouldQueue
{
    use Queueable, RunsDataTransfer;

    public const CHUNK = 500;

    public int $tries = 2;

    /** Must stay below the queue connection's retry_after. */
    public int $timeout = 3600;

    public function __construct(public int $transferId) {}

    public function handle(): void
    {
        $transfer = DataTransfer::find($this->transferId);

        if (! $transfer?->isActive()) {
            return;
        }

        $this->actingAs($transfer->user_id, fn () => $this->write($transfer));
    }

    private function write(DataTransfer $transfer): void
    {
        /** @var CsvExporter $exporter */
        $exporter = app($transfer->handler);
        $query = $exporter->query($transfer->options['filters'] ?? []);

        $transfer->update(['status' => 'running', 'total_rows' => $query->toBase()->getCountForPagination(), 'processed_rows' => 0]);

        $disk = Storage::disk('local');
        $disk->makeDirectory('data-transfers');
        $path = "data-transfers/export-{$transfer->id}.csv";

        $handle = fopen($disk->path($path), 'w');

        if ($handle === false) {
            throw new RuntimeException('The export file could not be written.');
        }

        $written = 0;

        try {
            // A UTF-8 BOM so Excel doesn't mangle non-Latin (e.g. Bengali) text.
            fwrite($handle, "\xEF\xBB\xBF");
            CsvFile::write($handle, $exporter->headers());

            foreach ($query->lazy(self::CHUNK) as $record) {
                CsvFile::write($handle, $exporter->row($record));

                if (++$written % self::CHUNK === 0) {
                    if (DataTransfer::whereKey($transfer->id)->value('status') === 'cancelled') {
                        fclose($handle);
                        $disk->delete($path);

                        return;
                    }

                    $transfer->update(['processed_rows' => $written]);
                }
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        $transfer->update([
            'status' => 'done',
            'file_path' => $path,
            'file_name' => $exporter->downloadName(),
            'total_rows' => $written,
            'processed_rows' => $written,
            'finished_at' => now(),
        ]);

        AdminActivity::log('exported', "{$transfer->label} exported: {$written} row(s)", $transfer->options['link'] ?? null, 'QUEUE', $transfer->user_id);

        $transfer->user?->notify(new AdminAlert(
            "{$transfer->label} export ready",
            "{$written} row(s). The file is kept for ".DataTransfer::KEEP_DAYS.' days.',
            $transfer->downloadUrl(),
            'Export',
        ));
    }
}
