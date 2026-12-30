<?php

namespace App\Services\Export;

use App\Support\CsvFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One exportable list. A concrete exporter only says which records match and how
 * one record becomes a row; App\Jobs\ExportCsvFile writes the file.
 *
 * A new export = a subclass plus a route to Admin\ExportController with
 * ->defaults('exporter', TheExporter::class).
 */
abstract class CsvExporter
{
    /**
     * The records to write. $filters is the export link's query string; "ids"
     * is the screen's bulk selection. The order must be stable: rows are read
     * in batches.
     *
     * @param  array<string, mixed>  $filters
     */
    abstract public function query(array $filters): Builder;

    /**
     * The spreadsheet's header row, in the order the importer expects.
     *
     * @return list<string>
     */
    abstract public function headers(): array;

    /**
     * One record's cells, in the same order as {@see headers()}.
     *
     * @return list<int|float|string|null>
     */
    abstract public function row(Model $record): array;

    /** The download name before the timestamp suffix, e.g. "posts". */
    abstract public function fileBaseName(): string;

    public function label(): string
    {
        return str($this->fileBaseName())->replace('-', ' ')->ucfirst()->toString();
    }

    public function downloadName(): string
    {
        return $this->fileBaseName().'-'.now()->format('Y-m-d-His').'.csv';
    }

    /** The header-only sheet behind the import modal's "Download template". */
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            CsvFile::write($handle, $this->headers());
            fclose($handle);
        }, $this->fileBaseName().'-import-template-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * The selected ids, or an empty list.
     *
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    protected function ids(array $filters): array
    {
        return array_values(array_map('intval', (array) ($filters['ids'] ?? [])));
    }
}
