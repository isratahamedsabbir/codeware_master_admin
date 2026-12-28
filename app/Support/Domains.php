<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * The domains of the admin, dealer, delivery and API hosts, kept in the
 * `domains` table (Admin → Domains) and laid over config('app.*') before any
 * route is bound to a host. A blank or missing row leaves the config default.
 */
class Domains
{
    public const LABELS = [
        'admin' => 'Admin Panel',
        'dealer' => 'Dealer Portal',
        'delivery' => 'Delivery Portal',
        'api' => 'REST API',
    ];

    public static function apply(): void
    {
        try {
            $urls = DB::table('domains')->pluck('url', 'key');
        } catch (\Throwable) {
            // No database or table yet (fresh install, before migrate).
            return;
        }

        $applied = false;

        foreach ($urls as $key => $url) {
            $host = parse_url((string) $url, PHP_URL_HOST);

            if (! isset(self::LABELS[$key]) || ! $host) {
                continue;
            }

            config(["app.{$key}_url" => rtrim($url, '/'), "app.{$key}_host" => $host]);
            $applied = true;
        }

        // Passkey settings are worked out from the hosts when config loads, so
        // they are worked out again from the new ones.
        if ($applied) {
            config(['fortify.passkeys' => (require config_path('fortify.php'))['passkeys']]);
        }
    }

    /** @param  array<string, string|null>  $urls  key => url */
    public static function save(array $urls): void
    {
        foreach (array_intersect_key($urls, self::LABELS) as $key => $url) {
            DB::table('domains')->updateOrInsert(
                ['key' => $key],
                ['url' => $url ?: null, 'updated_at' => now()],
            );
        }

        // Cached routes and config would keep answering on the old hosts.
        Artisan::call('config:clear');
        Artisan::call('route:clear');
    }
}
