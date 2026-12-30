<?php

namespace App\Jobs;

use App\Mail\QueuedMail;
use App\Services\OtpService;
use App\Services\PasswordResetService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Mails the one-time code a guest uses to claim the account their order just
 * created (see OrderPlacement). Queued: an SMTP round-trip must not hold up the
 * order. Best-effort — a failure is logged, never retried into a second code
 * (a reissued code would invalidate the first).
 */
class SendGuestAccountClaimEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public string $email)
    {
        $this->onQueue(QueuedMail::QUEUE);
    }

    public function handle(PasswordResetService $resets): void
    {
        $status = $resets->requestCode($this->email, PasswordResetService::REASON_ORDER);

        if ($status === OtpService::FAILED) {
            Log::error('Failed to send the guest account claim email', [
                'email' => $this->email,
                'error' => 'the code could not be emailed',
            ]);

            return;
        }

        if ($status === OtpService::THROTTLED) {
            // A code for this address is already outstanding, sent moments ago —
            // reissuing would only invalidate the one in their inbox.
            Log::warning('Guest account claim email skipped — a code was already sent', [
                'email' => $this->email,
            ]);
        }
    }
}
