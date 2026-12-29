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

        if (! $request->isMethod('post')) {
            return $this->screen($request, $step);
        }

        $origin = $request->headers->get('origin');
        abort_if($origin !== null && parse_url($origin, PHP_URL_HOST) !== $request->getHost(), 403);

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
        $validator = Validator::make($request->all(), [
            'domain' => ['required', 'string', 'max:200'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:200'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $errors = $validator->errors()->all();
        $domain = strtolower(trim((string) $request->input('domain')));
        $url = str_contains($domain, '://') ? $domain : $request->getScheme().'://'.$domain;
        $url = rtrim($url, '/');

        if ($domain !== '') {
            if (! preg_match('#^https?://[a-z0-9._-]+(:\d+)?$#', $url)) {
                $errors[] = 'Enter a domain only, for example admin.example.com.';
            } elseif (parse_url($url, PHP_URL_HOST) === $request->getHost()) {
                $errors[] = 'The admin domain must differ from the website domain.';
            }
        }

        if ($errors !== []) {
            return $this->screen($request, 2, $errors);
        }

        try {
            Installer::finish(
                (string) $request->input('name'),
                (string) $request->input('email'),
                (string) $request->input('password'),
                $url,
            );
        } catch (\Throwable $e) {
            report($e);

            return $this->screen($request, 2, ['Setup failed: '.$e->getMessage()]);
        }

        return redirect()->away($url.'/login');
    }

    /** @param  list<string>  $errors */
    private function screen(Request $request, int $step, array $errors = []): Response
    {
        return response()->view('install.index', [
            'step' => $step,
            'problems' => $errors,
            'input' => $request->except('password', 'password_confirmation'),
            'suggestedDomain' => 'admin.'.preg_replace('/^www\./', '', $request->getHost()),
        ], $errors === [] ? 200 : 422, [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
