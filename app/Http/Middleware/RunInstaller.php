<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Until the site is installed, every page is the setup screen.
 *
 * Global, ahead of routing and the `web` group: sessions, cache and settings all
 * live in the database, which may not exist yet. So there is no session or CSRF
 * token here; a POST must come from this same origin instead.
 */
class RunInstaller
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Installer::installed() || $request->is('up')) {
            return $next($request);
        }

        $step = Installer::migrated() ? 2 : 1;

        try {
            $code = Installer::setupCode();
        } catch (RuntimeException $e) {
            return $this->screen($request, $step, [$e->getMessage()]);
        }

        if (! $request->isMethod('post')) {
            return $this->screen($request, $step);
        }

        $origin = $request->headers->get('origin');
        abort_if($origin !== null && parse_url($origin, PHP_URL_HOST) !== $request->getHost(), 403);

        if (! hash_equals($code, strtoupper(trim((string) $request->input('setup_code'))))) {
            return $this->screen($request, $step, ['The setup code is not right. Open storage/app/setup-code.txt on the server and copy it from there.']);
        }

        return $step === 1 ? $this->database($request) : $this->admin($request);
    }

    private function database(Request $request): Response
    {
        $validator = Validator::make($request->all(), [
            'host' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'username' => ['required', 'string', 'max:80'],
            'password' => ['nullable', 'string', 'max:200'],
        ]);

        if ($validator->fails()) {
            return $this->screen($request, 1, $validator->errors()->all());
        }

        try {
            Installer::setUpDatabase(
                [
                    'host' => (string) $request->input('host'),
                    'port' => (string) $request->input('port'),
                    'database' => (string) $request->input('database'),
                    'username' => (string) $request->input('username'),
                    'password' => (string) $request->input('password'),
                ],
                $request->getSchemeAndHttpHost(),
            );
        } catch (RuntimeException $e) {
            return $this->screen($request, 1, [$e->getMessage()]);
        }

        // A fresh request, so the app boots on the new database.
        return redirect()->to($request->getSchemeAndHttpHost().'/');
    }

    private function admin(Request $request): Response
    {
        $errors = [];
        $domain = strtolower(trim((string) $request->input('domain')));
        $url = str_contains($domain, '://') ? $domain : $request->getScheme().'://'.$domain;
        $url = rtrim($url, '/');

        if ($domain === '') {
            $errors[] = 'Enter the admin domain.';
        } else {
            if (! preg_match('#^https?://[a-z0-9_-]+(\.[a-z0-9_-]+)+(:\d+)?$#', $url)) {
                $errors[] = 'Enter a domain only, for example admin.example.com.';
            } elseif (parse_url($url, PHP_URL_HOST) === $this->siteHost($request)) {
                $errors[] = 'The admin domain must differ from the website domain.';
            }
        }

        $password = (string) $request->input('admin_password');

        if (mb_strlen($password) < 12 || mb_strlen($password) > 200) {
            $errors[] = 'Choose an admin password of at least 12 characters.';
        } elseif ($password !== (string) $request->input('admin_password_confirmation')) {
            $errors[] = 'The two admin passwords do not match.';
        }

        if ($errors !== []) {
            return $this->screen($request, 2, $errors);
        }

        try {
            Installer::finish($url, $password);
        } catch (\Throwable $e) {
            report($e);

            return $this->screen($request, 2, ['Setup failed: '.$e->getMessage()]);
        }

        return redirect()->away($url.'/login');
    }

    /** The website's host: APP_URL, which step 1 saved. */
    private function siteHost(Request $request): string
    {
        return parse_url((string) config('app.url'), PHP_URL_HOST) ?: $request->getHost();
    }

    /** @param  list<string>  $errors */
    private function screen(Request $request, int $step, array $errors = []): Response
    {
        return response()->view('install.index', [
            'step' => $step,
            'problems' => $errors,
            'input' => $request->except('password', 'admin_password', 'admin_password_confirmation'),
        ], $errors === [] ? 200 : 422, [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
