<?php

namespace App\Http\Middleware;

use App\Support\SiteEditor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // A per-request nonce: Vite stamps it on the tags it emits, and views
        // can use $cspNonce on their own inline <script>/<style>.
        $nonce = base64_encode(Str::random(16));
        Vite::useCspNonce($nonce);
        View::share('cspNonce', $nonce);

        $response = $next($request);
        $headers = $response->headers;

        $headers->remove('X-Powered-By');
        header_remove('X-Powered-By');
        $headers->set('X-Content-Type-Options', 'nosniff');
        // The panel's editor screen is framed by the storefront's on-site editor
        // (a different host), so it alone drops X-Frame-Options; its CSP
        // frame-ancestors below names the site instead.
        if ($request->routeIs('admin.theme-settings.editor', 'admin.site-editor.media-picker')) {
            $headers->remove('X-Frame-Options');
        } else {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
        }
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', config('security.headers.permissions_policy'));

        // Back-office and sign-in screens never belong in a search index. The
        // meta tag in the layouts covers HTML; this header covers everything
        // else (redirects, Livewire/JSON responses, error pages).
        if ($this->isPrivateArea($request)) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        } elseif (! $headers->has('X-Robots-Tag')) {
            // Public pages: say "indexable" explicitly so SEO audits don't flag
            // the header as missing. A page's own noindex still wins — it is
            // emitted in the <meta robots> tag, and the strictest directive applies.
            $headers->set('X-Robots-Tag', 'index, follow');
        }

        if (! app()->environment(['local', 'testing']) && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', config('security.headers.hsts'));
        }

        if (config('security.csp.enabled')) {
            $name = config('security.csp.report_only')
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            $headers->set($name, $this->policy($nonce));

            // The part no page or custom code depends on is always enforced, also
            // while the script and style rules are only being reported.
            if (config('security.csp.report_only')) {
                $headers->set('Content-Security-Policy', "object-src 'none'; base-uri 'self'; frame-ancestors "
                    .implode(' ', array_unique(["'self'", ...$this->siteEditorOrigins()])));
            }
        }

        return $response;
    }

    /**
     * Admin / dealer / delivery / API hosts in full, plus the API paths, the
     * sign-in pages and the legacy /admin prefix on any host.
     */
    private function isPrivateArea(Request $request): bool
    {
        $host = $request->getHost();
        $siteHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        foreach (['admin_host', 'dealer_host', 'delivery_host', 'api_host'] as $key) {
            $privateHost = config('app.'.$key);

            // An API sharing the site's own host must not take the whole site
            // out of the index with it — 'api/*' below still covers that setup.
            if ($key === 'api_host' && $privateHost === $siteHost) {
                continue;
            }

            if (is_string($privateHost) && $privateHost !== '' && $privateHost === $host) {
                return true;
            }
        }

        return $request->is(
            'api/*',
            'admin', 'admin/*',
            'login', 'register', 'logout',
            'forgot-password', 'reset-password', 'reset-password/*',
            'two-factor-challenge', 'confirm-password', 'mfa-required',
            'email/verify', 'email/verify/*',
            'user/*',
        );
    }

    /**
     * The site and panel origins, which frame each other for the on-site editor
     * (App\Support\SiteEditor): the storefront frames the panel's editor screen.
     *
     * @return array<int, string>
     */
    private function siteEditorOrigins(): array
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $admin = config('app.admin_host');

        return array_values(array_filter([
            SiteEditor::origin((string) config('app.url')),
            is_string($admin) && $admin !== '' ? $scheme.'://'.$admin : null,
        ]));
    }

    private function policy(string $nonce): string
    {
        $cfg = config('security.csp');
        $dev = app()->isLocal() ? ['http://localhost:*', 'http://127.0.0.1:*', 'http://[::1]:*', 'ws://localhost:*', 'ws://127.0.0.1:*', 'ws://[::1]:*'] : [];
        $ws = ['wss:'];

        $directives = [
            'default-src' => ["'self'"],
            // Alpine's standard build evaluates expressions, hence unsafe-eval;
            // inline scripts are only allowed with the nonce.
            'script-src' => ["'self'", "'nonce-{$nonce}'", "'unsafe-eval'", ...$cfg['script_src'], ...$dev],
            'style-src' => ["'self'", "'unsafe-inline'", ...$cfg['style_src'], ...$dev],
            'font-src' => ["'self'", 'data:', ...$cfg['font_src']],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:'],
            'media-src' => ["'self'", 'blob:', 'https:'],
            'connect-src' => ["'self'", ...$ws, ...$cfg['connect_src'], ...$dev],
            'frame-src' => ["'self'", ...$this->siteEditorOrigins(), ...$cfg['frame_src']],
            'frame-ancestors' => ["'self'", ...$this->siteEditorOrigins()],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
        ];

        $policy = collect($directives)
            ->map(fn (array $sources, string $name) => $name.' '.implode(' ', array_unique($sources)))
            ->implode('; ');

        if ($cfg['report_uri']) {
            $policy .= '; report-uri '.$cfg['report_uri'];
        }

        return $policy;
    }
}
