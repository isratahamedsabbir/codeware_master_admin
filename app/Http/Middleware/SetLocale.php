<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Pick the language of a web request (see App\Support\Locale).
     *
     * On the site, `?lang=` stores a visitor's choice in their session; on a panel the
     * choice is a cookie set by the header's language menu. Either one only counts while
     * that language is active, so switching a language off brings everyone back to the
     * site's own. It also drives what spatie/laravel-translatable returns for
     * un-suffixed model attributes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Locale::isPanel($request)) {
            $picked = $request->cookie(Locale::PANEL_COOKIE);
        } else {
            $requested = $request->query('lang');

            if (is_string($requested) && Locale::isSupported($requested)) {
                $request->session()->put('frontend_locale', $requested);
            }

            $picked = $request->session()->get('frontend_locale');
        }

        App::setLocale(is_string($picked) && Locale::isSupported($picked) ? $picked : Locale::default());

        return $next($request);
    }
}
