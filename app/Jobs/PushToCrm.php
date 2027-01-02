<?php

namespace App\Jobs;

use App\Models\CrmLink;
use App\Models\CrmSync;
use App\Services\Crm\CrmClient;
use App\Services\Crm\CrmPayload;
use App\Support\Crm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends one record to the CRM as it is right now, not as it was when it changed,
 * so a late retry can never overwrite newer data with older.
 *
 * Retries are kept on the crm_syncs row and started by `crm:retry` (every
 * minute), not by the queue: they survive a cleared queue and show in the admin.
 */
class PushToCrm implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $uniqueFor = 600;

    public function __construct(public int $syncId) {}

    public function uniqueId(): string
    {
        return (string) $this->syncId;
    }

    public function handle(CrmClient $client): void
    {
        $sync = CrmSync::find($this->syncId);

        if ($sync === null || $sync->status !== 'pending') {
            return;
        }

        // One message per record at a time, so they arrive in order.
        $lock = Cache::lock("crm:push:{$sync->resource}:{$sync->record_id}", 60);

        if (! $lock->get()) {
            $sync->update(['next_attempt_at' => now()->addMinute()]);

            return;
        }

        try {
            // Only one worker gets past this, whatever was dispatched twice.
            if (CrmSync::whereKey($sync->id)->where('status', 'pending')->update(['status' => 'sending']) === 1) {
                $this->send($sync->refresh(), $client);
            }
        } finally {
            $lock->release();
        }
    }

    private function send(CrmSync $sync, CrmClient $client): void
    {
        if (! Crm::pushes($sync->resource)) {
            $sync->delete(); // Switched off while it was waiting.

            return;
        }

        try {
            $link = CrmLink::for($sync->resource, $sync->record_id);
            $record = Crm::query($sync->resource)->find($sync->record_id);
            $known = $link?->last_synced_at !== null;

            // Gone for good, or an account that became staff.
            $deleted = $record === null || (method_exists($record, 'trashed') && $record->trashed());

            // The CRM never heard of it, so it has nothing to delete.
            if ($deleted && ! $known) {
                $sync->delete();

                return;
            }

            $payload = $record
                ? CrmPayload::make($record)
                : ['site_id' => $sync->record_id, 'external_id' => $link?->external_id, 'deleted' => true];
            $hash = CrmPayload::hash($payload);

            // Nothing new: an unrelated save, or the echo of what the CRM itself just sent.
            if (! $sync->force && $link?->last_hash === $hash) {
                $sync->delete();

                return;
            }

            $sync->attempts++;
            $sync->event = $sync->resource.'.'.($deleted ? 'deleted' : ($known ? 'updated' : 'created'));
            $sync->save();

            $response = $client->send($sync->delivery_id, $sync->event, $payload);
            $sync->response_code = $response->status();

            if (! $response->successful()) {
                // The CRM refused it; the same message again would be refused again.
                $final = $response->clientError() && ! in_array($response->status(), [408, 425, 429], true);
                $this->recordFailure($sync, 'HTTP '.$response->status().': '.$response->body(), $final);

                return;
            }

            $this->link($sync, $hash, $response->json('external_id') ?? $response->json('data.external_id'));
            $sync->update(['status' => 'done', 'error' => null, 'next_attempt_at' => null, 'finished_at' => now()]);
        } catch (Throwable $e) {
            $this->recordFailure($sync, $e->getMessage());
        }
    }

    private function link(CrmSync $sync, string $hash, mixed $externalId): void
    {
        $values = ['last_hash' => $hash, 'last_synced_at' => now()];

        if (is_scalar($externalId) && filled($externalId)) {
            $values['external_id'] = Str::limit((string) $externalId, 191, '');
        }

        CrmLink::updateOrCreate(['resource' => $sync->resource, 'record_id' => $sync->record_id], $values);
    }

    private function recordFailure(CrmSync $sync, string $error, bool $final = false): void
    {
        $wait = CrmSync::BACKOFF[$sync->attempts - 1] ?? null;
        $final = $final || $wait === null;

        // A newer change already waiting will carry this one too.
        $superseded = CrmSync::where('resource', $sync->resource)->where('record_id', $sync->record_id)
            ->where('direction', 'out')->where('status', 'pending')->exists();

        $sync->update([
            'status' => $final || $superseded ? 'failed' : 'pending',
            'error' => Str::limit(trim(strip_tags($error)), 480),
            'next_attempt_at' => $final || $superseded ? null : now()->addMinutes($wait),
            'finished_at' => $final || $superseded ? now() : null,
        ]);
    }
}
