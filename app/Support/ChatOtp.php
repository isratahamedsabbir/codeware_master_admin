<?php

namespace App\Support;

use App\Mail\ChatOtpMail;
use App\Services\OtpService;
use Illuminate\Support\Facades\Mail;

/**
 * The code a guest proves their email with before a chat starts. Shared by the
 * storefront widget (Livewire\Frontend\ChatWidget) and the public chat API, so a
 * code asked for on one can be entered on the other. Hashing, the wrong-guess
 * limit and the hourly quota all come from OtpService.
 */
class ChatOtp
{
    public const PURPOSE = 'chat';

    /** How long a verified guest's resume token works before a new code is needed. */
    public const TOKEN_DAYS = 30;

    /** Emails a code. Returns null when it was sent, else the message to show. */
    public static function send(string $email, string $name): ?string
    {
        $outcome = app(OtpService::class)->issue(
            $email,
            self::PURPOSE,
            fn (string $code) => Mail::to($email)->send(new ChatOtpMail($code, $name)),
        );

        return match ($outcome) {
            OtpService::SENT => null,
            OtpService::THROTTLED => __('Please wait a moment before requesting another code.'),
            OtpService::RATE_LIMITED => __('Too many codes requested for this email. Please try again later.'),
            default => __('We could not send the code. Please try again.'),
        };
    }

    /** Spends a code. Returns null when it was right, else the message to show. */
    public static function verify(string $email, string $code): ?string
    {
        return match (app(OtpService::class)->verify($email, self::PURPOSE, $code)) {
            OtpService::VERIFIED => null,
            OtpService::LOCKED => __('Too many wrong attempts. Please request a new code.'),
            default => __('That code is incorrect or has expired.'),
        };
    }
}
