<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use App\Support\SiteEditor;
use App\Support\Themes;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the on-site editor bar and drawer (partials/_site-editor) to storefront
 * HTML while the session is flagged as an editing session. See App\Support\SiteEditor.
 */
class InjectSiteEditor
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || ! Themes::isStorefrontRequest($request) || ! SiteEditor::active($request)) {
            return $response;
        }

        $type = (string) $response->headers->get('Content-Type');

        if ($response->getStatusCode() !== 200 || ! str_contains($type, 'text/html')) {
            return $response;
        }

        $html = (string) $response->getContent();
        $at = strripos($html, '</body>');

        if ($at === false) {
            return $response;
        }

        $theme = Themes::active();
        $groups = collect(Themes::manifest($theme)['groups'] ?? []);
        $segment = trim($request->path(), '/');
        $group = $groups->contains('key', $segment) ? $segment : ($groups->first()['key'] ?? null);

        $bar = view('partials._site-editor', [
            'editorUrl' => SiteEditor::editorUrl($theme, $group),
            'groupName' => $groups->firstWhere('key', $group)['name'] ?? null,
            'exitUrl' => route('site-editor.exit'),
            'adminUrl' => route('admin.theme-settings'),
            'lists' => SiteEditor::lists(),
            'font' => SiteEditor::fontPicker(),
            'colors' => SiteEditor::colorPicker(),
            'toggles' => SiteEditor::togglePicker(),
            'locale' => app()->getLocale(),
            'editLocale' => SiteEditor::locale(),
            'languages' => Locale::active()->map(fn ($l) => ['code' => $l->code, 'label' => strtoupper($l->code), 'name' => $l->native_name ?: $l->name])->values()->all(),
        ])->render();

        $response->setContent(substr($html, 0, $at).$bar.substr($html, $at));

        return $response;
    }
}
