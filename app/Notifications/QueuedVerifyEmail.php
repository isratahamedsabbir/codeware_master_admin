<?php

namespace App\Notifications;

use App\Mail\QueuedMail;
use App\Support\Locale;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Laravel's verification email, sent from the same queue as every other mail. */
class QueuedVerifyEmail extends VerifyEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(QueuedMail::QUEUE);
        $this->locale(Locale::forRecipient());
    }
}
