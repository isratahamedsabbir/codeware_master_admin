<?php

namespace App\Concerns;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Per-IP limits for the public forms. Their API twins are throttled by route
 * middleware, which a Livewire action never passes through.
 */
trait LimitsSubmissions
{
    /** Counts one submission; false (with an error on $errorKey) when over the limit. */
    protected function withinSubmissionLimit(string $form, int $perMinute, int $perHour, string $errorKey): bool
    {
        $minute = "form:{$form}:m:".request()->ip();
        $hour = "form:{$form}:h:".request()->ip();

        if (RateLimiter::tooManyAttempts($minute, $perMinute) || RateLimiter::tooManyAttempts($hour, $perHour)) {
            $this->addError($errorKey, __('Too many attempts. Please try again later.'));

            return false;
        }

        RateLimiter::hit($minute, 60);
        RateLimiter::hit($hour, 3600);

        return true;
    }
}
