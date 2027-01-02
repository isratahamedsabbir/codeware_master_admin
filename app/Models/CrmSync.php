<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Str;

/**
 * One message to or from the CRM. Outgoing rows are the send queue: `pending`
 * waits for App\Jobs\PushToCrm, `sending` is being sent, `done` / `failed` are
 * final. At most one row per record is pending, so ten quick edits go out once.
 */
class CrmSync extends Model
{
    use Prunable;

    public const KEEP_DAYS = 30;

    /** Minutes to wait after the 1st, 2nd, ... failed attempt; after the last one it is `failed`. */
    public const BACKOFF = [1, 5, 30, 120, 360];

    /** A `sending` row not touched for this long has lost its worker. */
    public const STALE_MINUTES = 10;

    protected $guarded = [];

    protected $attributes = ['status' => 'pending', 'attempts' => 0, 'force' => false];

    protected function casts(): array
    {
        return [
            'force' => 'boolean',
            'next_attempt_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (CrmSync $sync) => $sync->delivery_id ??= (string) Str::uuid());
    }

    /** Log a request the CRM made to us. */
    public static function received(string $resource, ?int $recordId, string $event, int $code, ?string $error = null): void
    {
        static::create([
            'direction' => 'in',
            'resource' => $resource,
            'record_id' => $recordId,
            'event' => $event,
            'status' => $error === null ? 'done' : 'failed',
            'attempts' => 1,
            'response_code' => $code,
            'error' => $error === null ? null : Str::limit($error, 480),
            'finished_at' => now(),
        ]);
    }

    public function prunable(): Builder
    {
        return static::whereIn('status', ['done', 'failed'])->where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
