<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The API host serves the API and nothing else.
 *
 * Binding routes/api.php to that host keeps the API off the other hosts, but
 * not the other way round: the storefront, sign-in and theme routes have no
 * domain of their own, so without this they answer on the API host as well.
 * Global, so that unmatched URLs are covered too.
 */
class RestrictApiHost
{
    /**
     * Invoices and vouchers are here because their signed links are built
     * during API requests (and in the emails those send), so they carry the
     * API host — and a signature is only valid on the host it was made for.
     */
    private const ALLOWED = [
        'api/*',
        'sanctum/csrf-cookie',
        'invoices/*',
        'vouchers/*',
        'up',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $apiHost = config('app.api_host');

        // An API sharing the site's own host has nothing to be separated from.
        if ($request->getHost() !== $apiHost
            || $apiHost === parse_url((string) config('app.url'), PHP_URL_HOST)
            || $request->is(...self::ALLOWED)) {
            return $next($request);
        }

        return response()->json(['message' => 'Not Found.'], 404, [
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
}
