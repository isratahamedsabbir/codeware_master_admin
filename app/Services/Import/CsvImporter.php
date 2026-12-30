<?php

namespace App\Services\Import;

use App\Models\Page;
use App\Support\CsvFile;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Shared plumbing for the admin "Import CSV" buttons.
 *
 * Each concrete importer only describes how one spreadsheet row maps onto its
 * model; this base class opens the upload, keeps a tally, and turns any row
 * that throws into a readable "Line N: ..." entry instead of aborting the
 * whole import. A CSV column is optional unless its importer says otherwise,
 * so a file exported by this panel can always be imported back unchanged.
 */
abstract class CsvImporter
{
    /** How many row-level failures/warnings to keep for the result modal. */
    public const MAX_MESSAGES = 25;

    /**
     * Imports every row of the CSV at $path.
     *
     * @return array{
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     errors: list<string>,
     *     warnings: list<string>,
     *     verified: int,
     *     failed_checks: list<string>
     * }
     */
    public function import(string $path, bool $updateExisting, int $userId): array
    {
        $summary = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => [],
            'warnings' => [],
            'verified' => 0,
            'failed_checks' => [],
        ];

        $checks = [];

        $checkedHeader = false;

        foreach (CsvFile::rows($path) as $line => $row) {
            if (! $checkedHeader) {
                if (! array_key_exists($this->requiredColumn(), $row)) {
                    throw new RuntimeException(
                        'The CSV is missing the "'.$this->requiredColumnLabel().'" column. Download a template from this screen and use its header row.'
                    );
                }

                $checkedHeader = true;
            }

            try {
                // All or nothing: a row that fails half way leaves no record behind.
                $outcome = DB::transaction(fn () => $this->importRow($row, $updateExisting, $userId));
            } catch (Throwable $e) {
                report($e);
                $summary['skipped']++;
                $summary['errors'][] = "Line {$line}: ".$e->getMessage();

                continue;
            }

            $summary[$outcome['status']]++;

            if (isset($outcome['check'])) {
                $checks[$line] = $outcome['check'];
            }

            foreach ($outcome['warnings'] ?? [] as $warning) {
                $summary['warnings'][] = "Line {$line}: {$warning}";
            }
        }

        // Strict check, after every row is in: read each record back from the
        // database and compare it with what the sheet asked for.
        foreach ($checks as $line => [$model, $expected]) {
            $problems = $this->verify($model, $expected);

            if ($problems === []) {
                $summary['verified']++;
            } else {
                $summary['failed_checks'][] = "Line {$line}: ".implode('; ', $problems);
            }
        }

        $summary['failed_checks'] = array_slice($summary['failed_checks'], 0, static::MAX_MESSAGES);
        $summary['errors'] = array_slice($summary['errors'], 0, static::MAX_MESSAGES);
        $summary['warnings'] = array_slice($summary['warnings'], 0, static::MAX_MESSAGES);

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $expected  attribute => value the row wrote
     * @return list<string>
     */
    protected function verify(Model $model, array $expected): array
    {
        $record = $model->newQuery()->find($model->getKey());

        if ($record === null) {
            return ['the record is not in the database'];
        }

        $problems = [];

        foreach ($expected as $attribute => $value) {
            $stored = method_exists($record, 'isTranslatableAttribute') && $record->isTranslatableAttribute($attribute)
                ? $record->getTranslation($attribute, 'en', false)
                : $record->getAttribute($attribute);

            $same = is_numeric($value) && is_numeric($stored)
                ? abs((float) $stored - (float) $value) < 0.005
                : (string) $stored === (string) $value;

            if (! $same) {
                $problems[] = $attribute.' is "'.$stored.'", expected "'.$value.'"';
            }
        }

        if ((string) $record->slug === '') {
            $problems[] = 'it has no URL (slug)';
        }

        return $problems;
    }

    /**
     * The normalised header key a file must have before any row is touched.
     */
    abstract protected function requiredColumn(): string;

    /**
     * The human-readable name of that column, for the error message.
     */
    abstract protected function requiredColumnLabel(): string;

    /**
     * Creates or updates one row.
     *
     * @param  array<string, string>  $row
     * @return array{status: 'created'|'updated'|'skipped', warnings?: list<string>, check?: array{0: Model, 1: array<string, mixed>}}
     */
    abstract protected function importRow(array $row, bool $updateExisting, int $userId): array;

    /**
     * @param  array<string, string>  $row
     */
    protected function has(array $row, string $key): bool
    {
        return array_key_exists($key, $row);
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $keys
     */
    protected function hasAny(array $row, array $keys): bool
    {
        foreach ($keys as $key) {
            if ($this->has($row, $key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, string>  $row
     */
    protected function value(array $row, string $key): string
    {
        return trim($row[$key] ?? '');
    }

    /**
     * @param  array<string, string>  $row
     */
    protected function empty(array $row, string $key): bool
    {
        return $this->value($row, $key) === '';
    }

    /**
     * Builds a spatie/laravel-translatable payload from the export's paired
     * "X (EN)" / "X (BN)" columns, dropping blank locales.
     *
     * @param  array<string, string>  $row
     * @return array<string, string>
     */
    protected function translations(array $row, string $enKey, string $bnKey): array
    {
        return array_filter([
            'en' => $this->value($row, $enKey),
            'bn' => $this->value($row, $bnKey),
        ], fn (string $value) => $value !== '');
    }

    /**
     * Accepts the "Yes"/"No" values the export writes, plus the usual
     * spreadsheet spellings.
     *
     * @param  array<string, string>  $row
     */
    protected function boolean(array $row, string $key, bool $default = false): bool
    {
        if (($value = strtolower($this->value($row, $key))) === '') {
            return $default;
        }

        return in_array($value, ['1', 'yes', 'y', 'true', 'on'], true);
    }

    /**
     * Normalises the active/inactive status column. Returns null when the
     * column is blank so an update can leave the existing status alone, while
     * a create falls back to active (the same state the admin forms use).
     *
     * @param  array<string, string>  $row
     */
    protected function status(array $row, bool $creating): ?string
    {
        $value = strtolower($this->value($row, 'status'));

        if (in_array($value, ['active', 'published', 'publish', 'live'], true)) {
            return 'active';
        }

        if (in_array($value, ['inactive', 'draft', 'unpublished', 'hidden'], true)) {
            return 'inactive';
        }

        return $creating ? 'active' : null;
    }

    /**
     * Parses a date cell, returning null for a blank one.
     *
     * @param  array<string, string>  $row
     */
    protected function date(array $row, string $key): ?Carbon
    {
        $value = $this->value($row, $key);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            throw new RuntimeException('"'.$key.'" is not a valid date: '.$value);
        }
    }

    /**
     * Keeps the requested slug, or falls back to the title, and appends -2,
     * -3... until it no longer collides. Slugs are globally unique in the `slugs` table,
     * so two imported rows with the same title would otherwise fail the whole
     * row on the unique index.
     */
    protected function uniqueSlug(string $desired, ?int $ignorePageId = null, string $fallback = 'item'): string
    {
        $desired = trim($desired);
        $base = $desired === '' ? $fallback : Slug::lower($desired);

        if (Slug::make($base) === '') {
            // A title with no Latin characters (e.g. Bengali-only) slugifies
            // to nothing; keep the fallback rather than writing an empty slug.
            $base = $fallback;
        }

        $slug = $base;
        $suffix = 2;

        while (Slug::taken($slug, Page::class, $ignorePageId)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
