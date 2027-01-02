<?php

namespace App\Http\Middleware;

use App\Support\Crm;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The CRM signs in with its own key (Admin → CRM), not a user's token: it opens
 * /api/v1/crm and nothing else, and replacing it signs nobody out.
 */
class AuthenticateCrm
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Crm::keyMatches($request->bearerToken())) {
            return response()->json(['message' => 'Invalid CRM API key.'], 401);
        }

        abort_unless(Crm::enabled(), 403, 'The CRM connection is switched off.');

        return $next($request);
    }
}
