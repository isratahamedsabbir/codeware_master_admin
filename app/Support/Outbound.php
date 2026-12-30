<?php

namespace App\Support;

use Closure;

/**
 * Lets demo data be created without telling anyone about it: inside silently(),
 * a new Order or Booking sends no email, Telegram message or admin alert.
 * For seeders only — a real order or booking must always be announced.
 */
class Outbound
{
    private static bool $muted = false;

    public static function silently(Closure $callback): mixed
    {
        $before = self::$muted;
        self::$muted = true;

        try {
            return $callback();
        } finally {
            self::$muted = $before;
        }
    }

    public static function muted(): bool
    {
        return self::$muted;
    }
}
