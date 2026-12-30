<?php

namespace App\Mail;

use App\Support\EmailThemes;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TemplateDrivenMail extends QueuedMail
{
    /**
     * @param  array<int, Attachment>  $attachments
     */
    public function __construct(
        public string $subjectLine,
        public string $bodyHtml,
        public ?string $viewName = null,
        public string $emailTheme = 'default',
        array $attachments = [],
    ) {
        // attach() reads the bytes now: an Attachment holds a closure, which
        // cannot be serialized onto the queue.
        foreach ($attachments as $attachment) {
            $this->attach($attachment);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: $this->viewName ?? EmailThemes::view($this->emailTheme),
            with: [
                'subjectLine' => $this->subjectLine,
                'bodyHtml' => $this->bodyHtml,
                'emailTheme' => $this->emailTheme,
            ],
        );
    }
}
