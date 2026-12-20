<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\ProductDealer;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

/**
 * Shared, cached building blocks every public page needs (nav pages, the
 * frontend menu, the home page, the dealer/delivery login flags) — used by both
 * Themes/ThemeController so the theme's header/footer
 * partials get the same payload from a single source instead of duplicated
 * queries on every request.
 *
 * Page/MenuItem content is cached as plain attribute arrays and rehydrated on
 * every read, never as Eloquent objects — see Language::activeCached() for
 * why.
 */
class Frontend
{
    /**
     * Every standalone page (Home, About, Contact, FAQ, ...), in the admin's
     * chosen order — used as the site nav by the "default" theme.
     *
     * All of them render through the one page.blade.php of whichever theme is
     * active, so the theme either has standalone pages or has none: a theme
     * without that template 404s every one of these links, and the nav is
     * emptied rather than pointing the visitor at a dead end.
     *
     * @return Collection<int, Page>
     */
    public static function navPages(): Collection
    {
        $rows = ContentCache::remember('nav-pages', fn () => Page::ofType('page')->published()->orderBy('sort_order')->get()->map->getAttributes()->all());

        // slugRecord eager-loaded: every theme header prints each page's slug, which
        // is one lookup per page on every storefront request if left lazy.
        $pages = Page::hydrate($rows)->load('slugRecord');

        return Themes::has('page') ? $pages : $pages->take(0);
    }

    /**
     * The "Frontend" menu (see FrontendMenuSeeder, and /admin/menu), managed
     * by hand rather than auto-generated from the page list — used as the site
     * nav by the ecommerce theme. Other themes read their own menu
     * through groupItems().
     *
     * @return Collection<int, MenuItem>
     */
    public static function menuItems(): Collection
    {
        return static::renderableByTheme(static::menuCached('frontend-menu', 'frontend'));
    }

    /**
     * A theme's own menu group, filtered to what the active theme can render.
     * Lets a theme read a menu it owns (e.g. the portfolio one-pager's section
     * anchors) without this shared class knowing the theme exists.
     *
     * @return Collection<int, MenuItem>
     */
    public static function groupItems(string $cacheKey, string $group): Collection
    {
        return static::renderableByTheme(static::menuCached($cacheKey, $group));
    }

    /**
     * The "Quick Links" menu (see QuickLinksMenuSeeder) — the Home/Shop/shortcut
     * links rendered by the footer's Quick Links column.
     *
     * @return Collection<int, MenuItem>
     */
    public static function quickLinks(): Collection
    {
        return static::renderableByTheme(static::menuCached('quick-links', 'quick-links'));
    }

    /**
     * One storefront menu, read from the shared content cache as plain attribute
     * arrays and rehydrated on every read.
     *
     * @return Collection<int, MenuItem>
     */
    private static function menuCached(string $cacheKey, string $group): Collection
    {
        $rows = ContentCache::remember($cacheKey, fn () => MenuItem::where('group', $group)->where('is_active', true)->orderBy('sort_order')->get()->map->getAttributes()->all());

        return static::localizeLabels(MenuItem::hydrate($rows));
    }

    /**
     * Shows each link in the visitor's language. A menu label is one plain
     * string, written in the primary locale, so in any other locale a link to a
     * page takes that page's own translated title; a link with none falls back
     * to a translation of the label itself (Localization → Translations), then
     * to the label as typed.
     *
     * Done on the rehydrated items, not in the cached rows, because the locale
     * is per-request.
     *
     * @param  Collection<int, MenuItem>  $items
     * @return Collection<int, MenuItem>
     */
    private static function localizeLabels(Collection $items): Collection
    {
        $locale = app()->getLocale();

        if ($locale === Locale::primary()) {
            return $items;
        }

        $titles = ContentCache::remember('menu-page-titles', fn () => Page::ofType('page')->with('slugRecord')->get()
            ->mapWithKeys(fn (Page $page) => [$page->slug => $page->getTranslations('title')])
            ->all());

        return $items->each(function (MenuItem $item) use ($titles, $locale) {
            $url = (string) $item->url;

            // "#projects" is a section of the current page, and another site's
            // address is not ours to name.
            $host = parse_url($url, PHP_URL_HOST);
            $ownPage = ! str_starts_with($url, '#') && (! $host || $host === parse_url((string) config('app.url'), PHP_URL_HOST));
            $slug = ! $ownPage ? null : (trim((string) parse_url($url, PHP_URL_PATH), '/') ?: 'home');
            $title = $slug !== null ? ($titles[$slug][$locale] ?? null) : null;

            if (filled($title)) {
                $item->label = $title;

                return;
            }

            $translated = __($item->label);
            $item->label = is_string($translated) ? $translated : $item->label;
        });
    }

    /**
     * Drops the links the active theme can't render, so switching themes never
     * leaves a nav pointing into a page that theme doesn't have. Filtering
     * happens on the rehydrated collection rather than inside the cached query
     * because it depends on the active theme, which is per-request.
     *
     * @param  Collection<int, MenuItem>  $items
     * @return Collection<int, MenuItem>
     */
    private static function renderableByTheme(Collection $items): Collection
    {
        return $items->filter->isRenderableByCurrentTheme()->values();
    }

    /**
     * The "home" page — public root content, heavily reused across themes.
     */
    public static function homePage(): ?Page
    {
        $row = ContentCache::remember('home-page', fn () => Page::where('slug', 'home')->first()?->getAttributes());

        return $row ? Page::hydrate([$row])->first() : null;
    }

    /**
     * Whether the Dealer Login link should appear — hidden whenever nobody
     * could actually sign into the dealer portal: the 'dealer' role itself
     * deactivated or no active dealer exists for a user to be assigned to.
     * TTL'd rather than content-versioned: it depends on Role/ProductDealer
     * writes, which are too rare to justify bumping the shared version.
     */
    public static function showDealerLogin(): bool
    {
        return (bool) Cache::remember('frontend:show-dealer-login', 300, function () {
            $dealerRoleActive = Role::where('name', 'dealer')->where('status', 'active')->exists();

            return $dealerRoleActive && ProductDealer::active()->exists();
        });
    }

    /**
     * Whether the Delivery Login link should appear — hidden whenever nobody
     * could actually sign into the delivery portal: no rider left who is
     * unblocked, holds an active 'delivery_boy' role and none of the
     * ineligible ones (see User::scopeDeliveryBoys()). Deliberately not
     * TTL-cached like showDealerLogin(): blocking the last rider has to hide
     * the link straight away, and a single exists() query is cheap.
     */
    public static function showDeliveryLogin(): bool
    {
        return once(fn () => User::deliveryBoys()->exists());
    }
}
