<?php

namespace App\Support;

use App\Models\Language;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Throwable;

/**
 * Which language a request is shown in.
 *
 * The site's language is the `app_locale` setting; a visitor's own pick (?lang=) is kept
 * in their session. The admin, dealer and delivery panels are separate: a user's pick
 * there is a cookie of that panel's host, so it never changes what visitors see.
 */
class Locale
{
    /**
     * The locale the application is currently rendering in.
     */
    public static function current(): string
    {
        return App::getLocale();
    }

    /**
     * The configured locale: the `app_locale` setting, falling back to the language row
     * flagged default, then to config.
     */
    public static function default(): string
    {
        try {
            $stored = Setting::get('app_locale');

            if ($stored && static::isSupported($stored)) {
                return $stored;
            }

            $flagged = static::active()->firstWhere('is_default', true)?->code;

            if ($flagged) {
                return $flagged;
            }
        } catch (Throwable) {
            // Settings/languages table not migrated yet — fall through to config.
        }

        return config('app.locale');
    }

    /**
     * Match a search against a translatable column in any active language: a name that
     * was never translated is shown in its own language, so it is searched in it too.
     */
    public static function whereAnyTranslation(Builder $query, string $column, string $search, ?string $locale = null): Builder
    {
        $codes = array_unique(array_filter([$locale, static::primary(), ...static::codes()]));

        return $query->where(function (Builder $query) use ($codes, $column, $search) {
            foreach ($codes as $code) {
                $query->orWhere("{$column}->{$code}", 'like', "%{$search}%");
            }
        });
    }

    /** Cookie holding the language a panel user picked for the panel itself. */
    public const PANEL_COOKIE = 'panel_locale';

    /** Is this a request to the admin, dealer or delivery panel (each has its own host)? */
    public static function isPanel(?Request $request = null): bool
    {
        $panels = array_filter(array_map(
            fn (string $key) => config('app.'.$key),
            ['admin_host', 'dealer_host', 'delivery_host'],
        ));

        return in_array(($request ?? request())->getHost(), $panels, true);
    }

    /**
     * The language for something sent to a customer: a visitor's own, but never the
     * language a staff member happens to read the panel in.
     */
    public static function forRecipient(): string
    {
        return ! app()->runningInConsole() && static::isPanel() ? static::default() : static::current();
    }

    /**
     * Change the site's language: what every visitor without a pick of their own sees.
     */
    public static function set(string $code): void
    {
        if (! static::isSupported($code)) {
            return;
        }

        Setting::set('app_locale', $code);

        App::setLocale($code);
    }

    /**
     * The language flagged is_default in the Language table — guaranteed to
     * exist, be active, and be undeletable (see Language::makeDefault(),
     * Languages\Form). This is the "required" locale for translatable
     * content fields (Products, Posts, Pages, ...) and the source for their
     * slug generation — distinct from default(), which tracks the
     * separately admin-editable app_locale Setting governing which locale
     * the site/UI currently renders in. The two usually coincide but are not
     * guaranteed to.
     */
    public static function primary(): string
    {
        return static::active()->firstWhere('is_default', true)?->code ?? static::default();
    }

    /**
     * @return Collection<int, Language>
     */
    public static function active(): Collection
    {
        try {
            return Language::activeCached();
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * @return array<int, string>
     */
    public static function codes(): array
    {
        return static::active()->pluck('code')->all();
    }

    /**
     * The languages an admin form offers a language tab for on a translatable
     * field — the same set the tab strip itself draws, so the tabs and the
     * fields under them always agree.
     *
     * active(), except that a site with no languages configured yet still gets
     * one tab, for the primary locale. Before an admin has ever visited
     * /admin/languages the languages table is empty, and a translatable field
     * with no tab to bind to has nowhere to write its value at all — the form
     * would save an empty string for the primary language every time.
     *
     * Not for anything that picks a locale to *store*: this can hand back a
     * placeholder with no Language row behind it, so a select listing what the
     * site actually supports (app_locale) must keep reading active().
     *
     * @return Collection<int, Language>
     */
    public static function translatable(): Collection
    {
        $active = static::active();

        if ($active->isNotEmpty()) {
            return $active;
        }

        $primary = static::primary();

        return collect([(object) [
            'code' => $primary,
            'name' => strtoupper($primary),
            'native_name' => null,
            'flag' => null,
        ]]);
    }

    public static function isSupported(string $code): bool
    {
        return in_array($code, static::codes(), true);
    }

    public static function language(?string $code = null): ?Language
    {
        return static::active()->firstWhere('code', $code ?? static::current());
    }

    public static function label(?string $code = null): string
    {
        $code ??= static::current();

        $language = static::language($code);

        return $language?->native_name ?: ($language?->name ?: strtoupper($code));
    }

    public static function direction(?string $code = null): string
    {
        return static::language($code)?->direction ?: 'ltr';
    }

    public static function isRtl(?string $code = null): bool
    {
        return static::direction($code) === 'rtl';
    }
}
