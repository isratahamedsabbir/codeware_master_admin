<?php

namespace App\Mail;

use App\Support\Locale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Base class of every email the application sends: a plain Mail::send() of one
 * puts it on the "high" queue instead of talking to SMTP inside the request.
 * The worker has to serve that queue first: `queue:work --queue=high,default`.
 *
 * Encrypted because the payload carries one-time codes (and binary attachments)
 * and would otherwise sit readable in `jobs` / `failed_jobs`.
 */
abstract class QueuedMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public const QUEUE = 'high';

    public function queue($queue)
    {
        $this->queue ??= self::QUEUE;

        // The worker has no idea which language the request was in.
        $this->locale ??= Locale::forRecipient();

        return parent::queue($queue);
    }
}
