<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Where a queued CSV import stands: one entry per importer and admin, written
 * by ImportCsvFile and read by the import modal.
 */
class ImportStatus
{
    /**
     * @return array{state: 'queued'|'running'|'done'|'failed', result: ?array<string, mixed>, message: ?string}|null
     */
    public static function get(string $importer, int $userId): ?array
    {
        return Cache::get(static::key($importer, $userId));
    }

    /**
     * @param  array<string, mixed>|null  $result
     */
    public static function put(string $importer, int $userId, string $state, ?array $result = null, ?string $message = null): void
    {
        // An unfinished import expires, so a dead worker cannot block the
        // screen for good.
        $ttl = in_array($state, ['queued', 'running'], true) ? now()->addHours(2) : now()->addDay();

        Cache::put(static::key($importer, $userId), compact('state', 'result', 'message'), $ttl);
    }

    public static function forget(string $importer, int $userId): void
    {
        Cache::forget(static::key($importer, $userId));
    }

    private static function key(string $importer, int $userId): string
    {
        return 'csv-import:'.class_basename($importer).':'.$userId;
    }
}
