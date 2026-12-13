<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * The on-site editor: an admin opens the live storefront from Theme Settings →
 * Site Design and edits the page they are looking at in a drawer, instead of in a
 * Page Settings screen in the panel.
 *
 * The storefront and the panel are different hosts with different session cookies
 * (ScopeSessionCookieToHost), so the storefront cannot see that the visitor is an
 * admin. The panel therefore mints a short-lived signed link to the storefront
 * (enterUrl()); following it flags *that host's* session as an editing session,
 * and from then on every storefront page carries the editor bar. The drawer itself
 * is an iframe of the panel's own editor screen, which has the real admin login.
 */
class SiteEditor
{
    public const SESSION_KEY = 'site_editor_until';

    /** How long the storefront stays in editing mode without re-entering. */
    private const TTL_MINUTES = 240;

    /** Signed storefront link that switches editing mode on. Valid for two minutes. */
    public static function enterUrl(): string
    {
        $root = rtrim((string) config('app.url'), '/');

        URL::forceRootUrl($root);

        try {
            return URL::temporarySignedRoute('site-editor.enter', now()->addMinutes(2));
        } finally {
            URL::forceRootUrl(null);
        }
    }

    public static function enter(Request $request): void
    {
        $request->session()->put(self::SESSION_KEY, now()->addMinutes(self::TTL_MINUTES)->getTimestamp());
    }

    public static function leave(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public static function active(Request $request): bool
    {
        return $request->hasSession()
            && (int) $request->session()->get(self::SESSION_KEY, 0) > now()->getTimestamp();
    }

    /**
     * The attribute that marks a piece of text as editable in place: a theme
     * setting (`attr('theme_x_title')`) or one field of one row of a list setting
     * (`attr('theme_x_projects', 2, 'title')`). Empty for ordinary visitors, so
     * the public markup carries nothing of the editor.
     */
    public static function attr(string $key, ?int $row = null, ?string $field = null): string
    {
        if (! static::active(request())) {
            return '';
        }

        $path = $row === null ? $key : $key.'|'.$row.'|'.$field;

        return ' data-edit="'.e($path).'"';
    }

    /** @var array<string, array{label: string, fields: array<int, array<string, mixed>>, max: int}> lists drawn on this request */
    private static array $lists = [];

    /**
     * Marks a container as a list of rows the editor can add to (`list(...)`)
     * and each row inside it (`row($i)`). Registers the list's fields so the
     * editor's modal knows what to ask for. Empty for ordinary visitors.
     *
     * @param  array<int, array<string, mixed>>  $fields  name, label, optional type (text|textarea|media), placeholder
     * @param  array<string, string>  $defaults  values a new row starts with
     */
    public static function list(string $key, string $label, array $fields, int $max = 12, array $defaults = []): string
    {
        if (! static::active(request())) {
            return '';
        }

        static::$lists[$key] ??= ['label' => $label, 'fields' => $fields, 'max' => $max];

        return ' data-edit-list="'.e($key).'" data-edit-defaults="'.e(json_encode((object) $defaults)).'"';
    }

    /** Marks a row of chips that live in one comma-separated field (a project's tech stack). */
    public static function tags(string $key, int $row, string $field): string
    {
        return static::active(request()) ? ' data-edit-tags="'.e($key.'|'.$row.'|'.$field).'"' : '';
    }

    public static function tag(): string
    {
        return static::active(request()) ? ' data-edit-tag' : '';
    }

    /** Marks a picture the editor can replace (a theme upload setting such as the hero photo). */
    public static function image(string $key): string
    {
        return static::active(request()) ? ' data-edit-image="'.e($key).'"' : '';
    }

    public static function row(int $index): string
    {
        return static::active(request()) ? ' data-edit-row="'.$index.'"' : '';
    }

    /** The lists drawn on this request, with their current rows, for the editor's script. */
    public static function lists(): array
    {
        $slug = Themes::active();

        return collect(static::$lists)->map(fn (array $list, string $key) => $list + ['rows' => ThemeSettings::rows($slug, $key)])->all();
    }

    /**
     * Adds, changes or removes one row of a list setting. `$row` null appends.
     * Only lists an admin form declares (`setting-key`) can be touched, and a list
     * never grows past the `:max` that form declares.
     */
    public static function saveRow(string $key, ?int $row, array $values, bool $delete): bool
    {
        $slug = Themes::active();

        if (! preg_match('/^theme_'.preg_quote($slug, '/').'_[a-z0-9_]+$/', $key)) {
            return false;
        }

        $forms = static::forms($slug);

        if (! str_contains($forms, 'setting-key="'.$key.'"')) {
            return false;
        }

        $max = preg_match('/setting-key="'.preg_quote($key, '/').'"[^>]*?:max="(\d+)"/s', $forms, $m) ? (int) $m[1] : 24;
        $rows = ThemeSettings::rows($slug, $key);

        $clean = [];
        foreach ($values as $name => $value) {
            if (is_string($name) && preg_match('/^[a-z_]+$/', $name) && is_scalar($value)) {
                $clean[$name] = mb_substr(trim((string) $value), 0, 5000);
            }
        }

        if ($delete) {
            if ($row === null || ! isset($rows[$row])) {
                return false;
            }
            unset($rows[$row]);
        } elseif ($row === null) {
            if (count($rows) >= $max) {
                return false;
            }
            $rows[] = $clean;
        } else {
            if (! isset($rows[$row])) {
                return false;
            }
            $rows[$row] = $clean + $rows[$row];
        }

        return ThemeSettings::merge($slug, [$key => array_values($rows)]);
    }

    /** Source of the theme's admin forms: what they declare is what the editor may write. */
    private static function forms(string $slug): string
    {
        $forms = '';

        foreach (array_merge(glob(Themes::path().'/'.$slug.'/pages/*.blade.php') ?: [], glob(Themes::path().'/'.$slug.'/*settings.blade.php') ?: []) as $file) {
            $forms .= (string) file_get_contents($file);
        }

        return $forms;
    }

    /**
     * Writes one in-place edit back to the active theme's saved settings.
     * Returns the key actually written, or null when the target is not something
     * the theme's own forms declare — the editor can change only what the
     * admin forms can.
     */
    public static function save(string $key, ?int $row, ?string $field, string $value): ?string
    {
        $slug = Themes::active();

        if (! preg_match('/^theme_'.preg_quote($slug, '/').'_[a-z0-9_]+$/', $key)) {
            return null;
        }

        $forms = static::forms($slug);

        if ($row === null) {
            if (! str_contains($forms, 'settings.'.$key.'"') && ! str_contains($forms, 'upload-key="'.$key.'"')) {
                return null;
            }

            $locale = app()->getLocale();
            $target = $locale !== config('app.fallback_locale') && str_contains($forms, 'settings.'.$key.'_'.$locale.'"')
                ? $key.'_'.$locale
                : $key;

            return ThemeSettings::merge($slug, [$target => $value]) ? $target : null;
        }

        if (! str_contains($forms, 'setting-key="'.$key.'"') || $field === null || ! preg_match('/^[a-z_]+$/', $field)) {
            return null;
        }

        $rows = ThemeSettings::rows($slug, $key);

        if (! isset($rows[$row])) {
            return null;
        }

        $rows[$row][$field] = $value;

        return ThemeSettings::merge($slug, [$key => $rows]) ? $key : null;
    }

    /** The panel screen the drawer shows, for the settings group of the current page. */
    public static function editorUrl(string $themeSlug, ?string $group): string
    {
        return route('admin.theme-settings.editor', array_filter(['slug' => $themeSlug, 'page' => $group]));
    }

    /** Origin (scheme + host) of a URL, for CSP source lists. */
    public static function origin(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
