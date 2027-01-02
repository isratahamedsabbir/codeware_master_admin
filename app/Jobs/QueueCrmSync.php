<?php

namespace App\Jobs;

use App\Support\Crm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** "Sync all": puts every existing record of one kind in line, 200 per job. */
class QueueCrmSync implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const CHUNK = 200;

    public int $tries = 3;

    public function __construct(public string $resource, public int $afterId = 0) {}

    public function handle(): void
    {
        if (! Crm::pushes($this->resource)) {
            return;
        }

        $ids = Crm::query($this->resource)
            ->when($this->resource !== 'customer', fn ($q) => $q->whereNull('deleted_at'))
            ->where('id', '>', $this->afterId)->orderBy('id')->limit(self::CHUNK)->pluck('id');

        foreach ($ids as $id) {
            Crm::enqueue($this->resource, (int) $id, force: true);
        }

        if ($ids->count() === self::CHUNK) {
            self::dispatch($this->resource, (int) $ids->last());
        }
    }
}
