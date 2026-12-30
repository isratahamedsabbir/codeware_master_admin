<?php

namespace App\Jobs\Concerns;

use App\Models\DataTransfer;
use App\Notifications\AdminAlert;
use Illuminate\Support\Facades\Auth;
use Throwable;

/** What the import and export jobs share: acting as the admin, and failing. */
trait RunsDataTransfer
{
    public function failed(?Throwable $e): void
    {
        $transfer = DataTransfer::find($this->transferId);

        if (! $transfer?->isActive()) {
            return;
        }

        $message = $e?->getMessage() ?: 'The job stopped unexpectedly.';

        $transfer->update(['status' => 'failed', 'message' => $message, 'finished_at' => now()]);
        $transfer->deleteSource();

        $transfer->user?->notify(new AdminAlert(
            "{$transfer->label} {$transfer->direction} failed",
            $message,
            $transfer->options['link'] ?? null,
            ucfirst($transfer->direction),
        ));
    }

    /**
     * Models stamp the signed-in user (revisions, created_by). Whoever was
     * signed in before is put back, for the "sync" queue driver.
     */
    protected function actingAs(int $userId, callable $callback): void
    {
        $previous = Auth::user();
        Auth::onceUsingId($userId);

        try {
            $callback();
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetUser();
        }
    }
}
