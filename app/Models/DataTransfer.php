<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One queued CSV import or export. Written by ImportCsvFile / ExportCsvFile,
 * read by the list screens and the admin's transfer tray. Files live on the
 * private "local" disk and are pruned with the row after KEEP_DAYS.
 */
class DataTransfer extends Model
{
    use Prunable;

    public const IMPORT = 'import';

    public const EXPORT = 'export';

    public const ACTIVE = ['queued', 'running'];

    public const KEEP_DAYS = 7;

    /** An active transfer not touched for this long has lost its worker. */
    public const STALE_HOURS = 2;

    protected $guarded = [];

    protected $attributes = ['status' => 'queued', 'processed_rows' => 0];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'result' => 'array',
            'finished_at' => 'datetime',
            'dismissed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Queued or running, and not abandoned. */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE)->where('updated_at', '>', now()->subHours(self::STALE_HOURS));
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function percent(): ?int
    {
        return $this->total_rows ? min(100, (int) floor($this->processed_rows * 100 / $this->total_rows)) : null;
    }

    /** Relative on purpose: a queue worker does not know the admin host. */
    public function downloadUrl(): ?string
    {
        return $this->file_path ? route('admin.data-transfers.download', $this, false) : null;
    }

    public function cancel(): void
    {
        if (! $this->isActive()) {
            return;
        }

        $this->update(['status' => 'cancelled', 'finished_at' => now()]);
        $this->deleteSource();
    }

    public function deleteSource(): void
    {
        if ($this->source_path) {
            Storage::disk('local')->delete($this->source_path);
        }
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }

    protected function pruning(): void
    {
        $this->deleteSource();

        if ($this->file_path) {
            Storage::disk('local')->delete($this->file_path);
        }
    }
}
