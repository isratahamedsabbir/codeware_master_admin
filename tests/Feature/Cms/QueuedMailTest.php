<?php

use App\Mail\TemplateDrivenMail;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

it('puts mail on the high queue, encrypted, and can still send it from there', function () {
    config(['queue.default' => 'database', 'mail.default' => 'array']);

    $binary = "%PDF-1.7\n\xE2\xE3\xCF\xD3";

    Mail::to('jane@example.com')->send(new TemplateDrivenMail(
        'Secret 123456',
        '<p>Body</p>',
        attachments: [Attachment::fromData(fn () => $binary, 'file.pdf')->withMime('application/pdf')],
    ));

    $job = DB::table('jobs')->sole();

    expect($job->queue)->toBe('high')
        ->and($job->payload)->toContain(class_basename(SendQueuedMailable::class))
        ->and($job->payload)->not->toContain('123456')
        ->and(Mail::getSymfonyTransport()->messages())->toBeEmpty();

    $this->artisan('queue:work', ['--once' => true, '--queue' => 'high,default'])->assertSuccessful();

    $sent = Mail::getSymfonyTransport()->messages()->sole()->getOriginalMessage();

    expect($sent->getSubject())->toBe('Secret 123456')
        ->and($sent->getAttachments()[0]->getBody())->toBe($binary)
        ->and(DB::table('jobs')->count())->toBe(0);
});

it('serves emails before older jobs with a plain queue:work', function () {
    config(['queue.default' => 'database', 'mail.default' => 'array']);

    DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => time() - 60, 'created_at' => time() - 60]);
    Mail::to('jane@example.com')->send(new TemplateDrivenMail('Hi', '<p>Body</p>'));

    $this->artisan('queue:work', ['--once' => true])->assertSuccessful();

    expect(Mail::getSymfonyTransport()->messages())->toHaveCount(1)
        ->and(DB::table('jobs')->pluck('queue')->all())->toBe(['default']);
});
