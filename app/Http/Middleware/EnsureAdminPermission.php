<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Per-permission check for admin pages and admin API endpoints (see AdminAccess). */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(AdminAccess::allowsRoute($request->user(), $request->route()?->getName()), 403);

        return $next($request);
    }
}
