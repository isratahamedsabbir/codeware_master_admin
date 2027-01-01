<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * One allowance of wrong passwords per IP address, shared by the admin, dealer and
 * delivery logins. Their own limits count one email at a time, which does nothing
 * against a script trying a common password on many accounts. The website and API
 * logins apply the same numbers through the 'login' rate limiter.
 */
final class LoginIpLimit
{
    /** Leaves room for an office or a mobile carrier sharing one address. */
    public const MAX_ATTEMPTS = 30;

    public const MINUTES = 5;

    /** @throws ValidationException */
    public static function check(): void
    {
        if (! RateLimiter::tooManyAttempts(self::key(), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn(self::key());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
        ]);
    }

    public static function hit(): void
    {
        RateLimiter::hit(self::key(), self::MINUTES * 60);
    }

    private static function key(): string
    {
        return 'panel-login-ip|'.request()->ip();
    }
}
