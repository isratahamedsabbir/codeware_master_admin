<?php

namespace App\Console\Commands;

use App\Jobs\PushToCrm;
use App\Models\CrmSync;
use App\Support\Crm;
use Illuminate\Console\Command;

class RetryCrmSyncs extends Command
{
    protected $signature = 'crm:retry';

    protected $description = 'Send the CRM messages whose next attempt is due';

    public function handle(): int
    {
        if (! Crm::enabled()) {
            return self::SUCCESS;
        }

        // Left behind by a worker that died while sending.
        CrmSync::where('status', 'sending')
            ->where('updated_at', '<', now()->subMinutes(CrmSync::STALE_MINUTES))
            ->update(['status' => 'pending', 'next_attempt_at' => now()]);

        // A slice per minute, so a CRM coming back up is not flooded.
        $due = CrmSync::where('status', 'pending')->where('next_attempt_at', '<=', now())
            ->orderBy('next_attempt_at')->limit(500)->pluck('id');

        $due->each(fn (int $id) => PushToCrm::dispatch($id));

        $this->info("{$due->count()} queued.");

        return self::SUCCESS;
    }
}
