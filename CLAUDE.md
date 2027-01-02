# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Codeware is a two-part project:
- **Laravel backend** (this directory): Admin panel (Livewire/Flux) + REST API
- **Next.js frontend** (`codeware-frontend/`): Public-facing site (Next.js 16, React 19 — early scaffold, not yet built)

## Commands

### PHP / Laravel (run from `d:\herd\codeware`)

PHP binary: `C:\Users\User\.config\herd\bin\php85\php.exe`

```bash
composer dev          # Start server + queue + Vite concurrently
composer test         # config:clear → lint:check → pest (full CI suite)
composer lint         # pint --parallel (auto-fix)
composer lint:check   # pint --parallel --test (lint without fixing)

php artisan test                          # Run all tests
php artisan test --filter "test name"     # Run a single test
./vendor/bin/pest --filter "test name"    # Alternative single test
php artisan migrate                       # Run migrations
php artisan tinker                        # REPL
```


### Next.js (run from `codeware-frontend/`)

```bash
npm run dev     # Development server (localhost:3000)
npm run build   # Production build
npm run lint    # ESLint
```

> **Warning**: Next.js 16.x has breaking API/convention changes from prior versions. Read `node_modules/next/dist/docs/` before writing frontend code.

## Architecture

### Authentication & Authorization

- Auth is handled by **Laravel Fortify** (login/register/2FA)
- Admin access is gated by Spatie roles on the `User` model (`admin`, or any role with `access admin panel`) — there is no separate super-admin flag
- Gate `access-admin` is defined in `AppServiceProvider` — used by both `AdminMiddleware` (web) and `can:access-admin` (API)
- After login, admins redirect to `admin.dashboard`; regular users go to `dashboard`
- API admin endpoints require `auth:sanctum` + `can:access-admin`

**Permissions** (`App\Support\AdminAccess`): deny by default. A screen outside `SECTIONS` (or `SCREENS`, for one that differs from the rest of its section, e.g. `orders.pos`) is admin-only; a listed one opens with "{verb} {noun}". `EnsureAdminPermission` checks routes and the admin API, `AdminLivewireGuard` every Livewire action (the method name decides the verb), the sidebar and dashboard ask `allowsRoute()`.
- A new shop screen = an entry in `SECTIONS` + its permissions in `RolePermissionSeeder` + a migration for existing sites. Do not put its route in the `can:access-admin-system` group or its prefix in `MenuItem::SYSTEM_ROUTE_PREFIXES`; both mean admin only. A form component also needs its id property in `AdminLivewireGuard::ID_PROPERTIES` (else saving counts as "create"). An `updated…()` hook that writes a setting is not covered by the guard: call `Gate::authorize()` in it.
- Checks that are not a screen: `AdminAccess::refunds()` (`refund orders`: POS returns, marking an order refunded), `seesCosts()` (`view cost prices`), `changesStock()` (`update inventory`, also in the product form and CSV import). Every new place that prints or writes a cost must ask `seesCosts()`.
- `view customers` opens Users limited to `User::customers()`; the user form, card and block switch stay admin-only.
- `RolePermissionSeeder` is safe on a live site: it adds what is missing and never changes a role that exists. The shop roles (`SHOP_ROLES`: manager, cashier, order-staff, inventory-staff, accountant) arrive switched off.
- Whatever grants access asks for the admin's password first: `use ConfirmsPassword`, `if (! $this->passwordConfirmed('save')) return;`, and include `partials._admin-confirm-password`. Log role and permission changes with `AdminActivity::diff()`.

### Admin Panel (Livewire)

Routes are in `routes/admin.php` under the `admin.*` named route group. Every route maps directly to a Livewire component in `app/Livewire/Admin/`. Components render using the `layouts.admin` blade layout with Flux UI (`flux:sidebar`, `flux:icon.*`, etc.).

### REST API (`/api/v1/`)

Two tiers in `routes/api.php`:

| Tier | Prefix | Auth |
|------|--------|------|
| Public (read-only) | `/api/v1/` | None |
| Admin (CRUD) | `/api/v1/admin/` | `auth:sanctum` + `can:access-admin` |

Controllers live in `app/Http/Controllers/Api/V1/` (public) and `app/Http/Controllers/Api/V1/Admin/` (admin).

Public API supports `?locale=en|bn` query parameter for translated fields, and `?per_page=N` pagination with a `{data, meta}` response envelope.

### Models & Domain

| Domain | Models | Notes |
|--------|--------|-------|
| CMS | `Post`, `Page`, `Category`, `Tag`, `PageRevision` | Page auto-creates revisions on content update |
| Products | `Product`, `ProductCategory` | Products have `puck_data` (JSON) for visual editor |
| Media | `MediaLibrary` | Custom (not Spatie); exposes `url` via Storage accessor |
| Settings | `Setting` | Key-value store, cached with `Cache::rememberForever` |

**Soft deletes**: `Post`, `Page`, `Product`, `ProductCategory` all use `SoftDeletes`.

**Translatable fields** (via `spatie/laravel-translatable`, locales `en`/`bn`): title/name, content/description, excerpt, SEO fields. Stored as JSON. When reading from a translatable field that may be an array, always check `is_array()` — see existing models for the pattern.

**Slugs**: every slug lives in ONE table, `slugs` (`App\Models\SlugRecord`: `slug`, `sluggable_type`, `sluggable_id`), and is unique across all of it — a page, a service, a brand and a job post can never share an address. `Page`, `Service`, `Voucher`, `JobPost`, `ProductBrand` and `Tag` own a row through the `HasSlug` concern (no `slug` column on their tables); `Product`, `Post` and the two category models still proxy to their paired Page. `$model->slug` / `fill(['slug' => ...])` work as before, `where('slug', ...)` is translated by `SlugAwareBuilder` (filters only — select/order by `slug` must go through the `slugRecord` relation), and validation uses `Slug::uniqueRules()` / `Slug::isAvailable()`. A model saved without a slug gets one from the primary-locale title/name, suffixed `-2`, `-3`… on a collision; an existing slug is never regenerated. A new slug-bearing model = `use HasSlug` and nothing else (no column, no `saving` hook). `Menu` and `Type` keep their own `slug` columns: those are internal keys, not URLs.

**SEO** lives in ONE table, `seos` (`App\Models\Seo`): one row per page (`page_id` unique, cascade on delete) holding `seo_title`/`seo_description`/`og_title`/`og_description`/`twitter_title`/`twitter_description` (translatable JSON), `og_image`, `twitter_image`, `no_index`, `no_follow`, `canonical_base`, `canonical_slug`. There are no SEO columns on `pages` any more. `Page` owns the row through the `HasSeo` concern (`seo()` hasOne) and **proxies** the twelve fields, so `$page->seo_title`, `$page->no_index`, `$page->update(['og_image' => ...])`, `getTranslations('seo_title')` all work as before — reads come from the row, writes are queued and land on the row when the page saves; a page that was never given SEO copy has no row (empty writes never create one). Eager-load `with('seo')` in lists that print SEO values; filter with `Page::indexable()` (never `where('no_index', ...)` — it is not a column). Products, posts and categories keep their SEO on their paired Page, so they share the same table. A page may borrow another page's SEO: `pages.seo_page_id` (Theme Settings → Page Settings → SEO dropdown; also an admin API key). Reads — `$page->seo_title`, the public site, the public API — present the chosen source's row, else the page's own row (blank fields then fall back to the site-wide defaults); the page forms and the admin API always edit the page's *own* row (`ownSeoAttribute()` / `ownSeoTranslations()`), and `Page::indexable()` judges by the presented SEO. The default theme lists only the seeded **Default** page (`data/pages/default.json`, inactive, never in the nav), which is also an option in every theme's SEO dropdown. Every page owns exactly one `seos` row, created with the page (`Seo::ensureForAllPages()` backfills one written around the model). Admin → SEO (`/seo`, `Livewire\Admin\Seo\Index`) holds only the site-wide defaults (Settings, group `seo`) that pages without their own SEO copy inherit, and the canonical base links; a page's own SEO is edited on its form (`partials/_admin-seo-fields`). The admin API takes the same SEO keys on pages, posts, products and product categories (`App\Support\Seo\SeoInput`: rules, `sent()`, `without()`, `present()`): every key optional — sent means written (null clears), not sent means untouched, and show/index responses carry a `seo` object with every field.

**Public URLs (`/slug`)**: `Route::fallback` → `App\Http\Controllers\Themes\SlugController` serves `/{slug}` and `/{prefix}/{slug}` by looking the slug up in `slugs` and running the active theme's own controller (a fallback, not a `/{slug}` route: Laravel keys routes by method+URI, so a second `/{slug}` would overwrite the themes' `page` route; for the same reason the route table holds only the last theme's `blog/{slug}`, so the controller is found by theme namespace, not by route lookup). What the site *links to* is Settings → General → URL structure (`url_prefix_{product,post,service}`, group `urls`, read through `App\Support\UrlStructure`; empty prefix = bare `/slug`). Link to records with `UrlStructure::url()`/`path()`, not `route('products.show')`; the themes' own `/products/{slug}` / `/blog/{slug}` routes are unchanged and keep working.


### CSV import / export

Every import and export is queued and tracked in `data_transfers` (`App\Models\DataTransfer`): progress, cancel and download in the admin's corner tray (`Livewire\Admin\DataTransfers\Tray`), a bell notification when done, rows and files pruned after 7 days (scheduler). Needs a queue worker and the scheduler. A new export = a `Services\Export\CsvExporter` subclass + a `…/export` route to `ExportController::class` with `->defaults('exporter', X::class)` inside the screen's permission/feature group; never stream from a controller. A new import = a `Services\Import\CsvImporter` subclass + `use ImportsCsv` on the list component. `ImportCsvFile` works in chunks of 200 and resumes where it stopped; failed rows are downloadable as CSV. Write cells with `CsvFile::write()` (formula-injection escaping). Tests read an export with `exportedCsv($route, $query)`.

### Storefront conventions

- **Category flags.** `categories.featured` and `categories.top_category` are independent switches (Admin → Categories, one toggle column each). *Top category* feeds the picture-card **Top categories** row near the top of the classic home page; *Featured* gives a category its own **product row** further down (every featured category with products gets one, no limit). Classic home order: hero → top categories → featured products → best sellers → advertisement → new arrivals → brands → featured-category rows → CMS sections. The partials are `themes/classic_ecommerce/views/partials/_home-*.blade.php`; `views/index.blade.php` only prepares data and `@include`s them in that order.
- **Discount badge.** Never compute "-X%" in a template. Use `Product::discountPercent()` (the combination the card opens on, for products with options) and `Product::percentOff($regular, $sale)`. The option picker announces `discountPercent` in its `variant-selected` event so cards and product pages update when an option is picked.
- **Product card footer** (classic): divider → options zone of fixed height (the picker's chips, or the "Standard item" note) → button. The picker's chip box carries the hook class `card-options`; a theme sets its height from outside with `[&_.card-options]:…` instead of the shared picker view knowing about any theme. New Tailwind classes need `npm run build`.
- **Images:** `loading="lazy"` + `decoding="async"` on everything below the fold; never lazy-load the header logo, hero or product gallery's first image.

### Popup

One site-wide popup, managed in Theme Settings → Popup (`livewire/admin/theme-settings/partials/_popup`), never per theme. `App\Support\Popup` owns every `popup_*` setting (defaults, allowed options, validation rules, `status()` for the admin, `forRequest()` for the storefront). `frontend/partials/_chat-widget` includes `_popup`, so a theme page that has the chat bubble has the popup; pass `['withoutPopup' => true]` to that include where it must not open (landing pages do). `_popup-card` is the one template for both the storefront and the admin preview; its styles and script are inline and framework-free, because most storefront pages load neither Livewire nor Alpine. A coupon popup stops by itself when the coupon expires, runs out or is deleted; an email-signup popup (`POST /popup/subscribe`) never puts its coupon code in the page. Other languages' copy is stored as `{key}_{code}`. `?popup_preview=1` skips the page, audience, device and frequency rules.

### First-run installer

While `storage/app/installed` is absent and there are no users, every page is the setup screen (`RunInstaller` global middleware + `App\Support\Installer`): an existing, empty MySQL database is migrated, then `AdminSeeder` and the essential (non-demo) seeders run and the admin domain is saved (`Installer::SEEDERS` — add a new required seeder there too). The lock file is written on the first request of any site that already has users. It is off in tests unless `Installer::$enabledInTests`. Both steps need the setup code from `storage/app/setup-code.txt` (written on the first visit, deleted when done), and step 2 asks for the admin@admin.com password; the other seeded accounts get a random one. Outside production `AdminSeeder` still uses 12345678; in production `BlockDefaultPassword` holds any panel account on a seeded password at its profile.

### Order stock

Every order takes stock when it is placed and is refused when an item is short (`Stock::takeFor()`, called in the placement transaction of both `OrderPlacement` and the API `OrderController`); cancelling gives it back and reopening takes it again (`Order::booted()`). The POS takes its own. Digital products have no stock. Coupons are counted only through `Coupon::redeem()`, which locks the row; never `increment('used_count')` directly.

### Inventory

- Stock is written only through `App\Support\Stock`: `adjust()` for a change, `saveProduct()` for a form or import that carries quantities. Never `update(['quantity' => …])`: it leaves no `stock_movements` row. An edit form keeps `Stock::levels()` from when it opened and passes it as `$loaded`, so only what the person changed is applied and a sale made meanwhile survives.
- `products.stock_status` (in | low | out) is set by `Product` on save; filter lists by it. With options, one low option makes the product low. After a raw write or a change of the site-wide level run `Stock::refreshStatuses()` (`php artisan stock:refresh`).
- Reorder level: option → product → `product_min_stock_quantity` (`Product::reorderLevel()`). Cost: option → product (`Product::unitCost()`), a moving average updated by stock received with a cost. Option values live in `variation_inventory`, not `variations`, because `variations` is public; `cost_price` and `variation_inventory` are `$hidden` and must stay out of the storefront, the public API and the dealer panel.
- `Stock::adjust()` rings the admins' bell once when an active item becomes low, and once when it runs out.

### CRM connection

Customers, products and orders are shared with an external CRM from Admin → CRM (feature `crm`, off until its switch is on). `App\Support\Crm` owns every `crm_*` setting (write them with `Crm::set()`, which keeps them off `/settings/public`) and the direction per resource: off, push (site → CRM), pull (CRM → site) or both.

- **Out:** `CrmObserver` → `Crm::queue()` → one `pending` row per record in `crm_syncs` → `PushToCrm` posts the record *as it is at send time*, signed, to the webhook URL. Retries live on the row and are started by `crm:retry` (scheduler), so both a queue worker and the scheduler must run. A change written with a query-builder `update()` fires no model event and is not sent: call `Crm::queue($model)`.
- **In:** `/api/v1/crm/{customers|products|orders}` (`AuthenticateCrm`, its own API key) → `CrmInbound::upsert()`, keyed on the CRM's `external_id`; our id is always called `site_id`. Order prices are never taken from the request, and staff, dealer and rider accounts are out of reach (`Crm::query('customer')`).
- **No echo:** `crm_links` pairs the two records and keeps a hash of the last agreed data; a record whose `CrmPayload` hash is unchanged is not sent. `CrmPayload` is the CRM's contract: add fields, never rename them.

### Demo data (seeders)

`php artisan migrate:fresh --seed` fills every screen with fake data. `DatabaseSeeder` runs the real-content seeders first (roles, settings, pages, menus…), then `DemoContentSeeder` (products, posts, services), `OrderSeeder`, and finally `DemoExtrasSeeder`, which covers everything else (FAQs, reviews, wishlists, chat, contacts, calendar, media, documents…) and tops up every Featured/Top category to at least four products. Each block of `DemoExtrasSeeder` only fills a table that is still empty, so `php artisan db:seed --class=DemoExtrasSeeder` is safe on an existing database. Fake data only — skip on a real deploy's first seed.

### Code style

`composer lint` (Pint) fixes style, `composer lint:check` is what CI runs and must pass. Run `composer lint` before committing; do not hand-format imports or spacing.

### Plugins

Modular plugins live in `plugins/{slug}/` (registry: `App\Support\Plugins`, wiring: `PluginServiceProvider`). Each needs `plugin.json` (name, version, description, author, icon, `default`) and `index.blade.php` (its management screen, rendered at `admin.plugins.show` inside the admin layout with `$plugin` in scope). Optional: `routes.php` (mounted at `/plugins/{slug}/…`, names `admin.plugins.{slug}.*`), `migrations/`, extra views (`plugin-{slug}::name`). Install/activate/remove at Plugins → Plugin Settings (`admin.plugin-settings`); active slugs are stored in the `plugins_active` setting. Activating runs the plugin's own `migrations/` (it stays off if they fail) and clears the route cache; a broken `routes.php` or `header.blade.php` is logged and skipped. `Plugins::toZip()` puts the saved settings in the zip's `plugin.json`, and an installed package always starts inactive with its `default` flag dropped. `"default": true` plugins are always on and undeletable. The sidebar "Plugins" dropdown is built at runtime by `Plugins::extendMenu()` (not stored in `menu_items`).

### Themes

Themes are modules too, in `themes/{slug}/` (registry: `App\Support\Themes`, settings in `App\Support\ThemeSettings`, wiring: `ThemeServiceProvider`). Everything a theme is made of lives in its folder, so the folder is the unit that gets zipped and handed over. Don't put theme files back in `resources/`, `routes/` or `public/`.

```
themes/{slug}/
    theme.json                manifest + settings values in one file
    settings.blade.php        its admin settings screen (admin markup, not a storefront view)
    routes/web.php            its storefront routes (optional)
    Controllers/              namespace Themes\{Slug}\Controllers — autoloaded, no composer dump
    Support/                  namespace Themes\{Slug}\Support — theme-only helpers/read models
    views/                    every storefront template, view namespace theme-{slug}::
        index.blade.php         the home page (route `home`) — every theme needs one
        page.blade.php, shop.blade.php, ...   one page template per route name
        account/, auth/, errors/   grouped pages (errors/404.blade.php = the theme's own 404)
        partials/_*.blade.php      fragments a page @includes — the underscore is the convention
    database/migrations/      auto-loaded via loadMigrationsFrom()
    database/seeders/         namespace Themes\{Slug}\Database\Seeders — NOT auto-discovered
    public/                   everything the web serves, at /themes/{slug}/...
        css/theme.css         its own Vite entry (optional)
        css/, js/, img/       hand-written static files, served as-is
```

The folder name **is** the slug (`^[A-Za-z0-9_-]+$`), and `Themes::all()` is a `scandir` of `themes/` cached for a day under `themes:all` — after adding a folder by hand, `php artisan cache:clear`.

**Partials are underscored everywhere**, not just in themes: anything a page `@include`s lives at `partials/_*.blade.php` — `resources/views/partials/`, `resources/views/frontend/partials/`, `resources/views/livewire/**/partials/`, `themes/{slug}/partials/`. The view name is `partials._name` (`@include('partials._head')`, `@include('theme-classic_ecommerce::account.partials._status-badge')`). Full-page templates (`auth/`, `errors/`, `pages/`) and `<x-...>` components under `resources/views/components/` keep their plain names — a component is invoked as a tag, not included as a fragment. Two things key off the underscore: `resources/css/storefront-shared.css` excludes admin markup with `@source not '../views/partials/_admin-*'`, and `Themes::create()` scaffolds `_header`/`_footer`, so a new partial must be added under the convention or it silently changes the storefront bundle.

**How a request flows:** the active theme is the `site_theme` setting (Admin → Theme Settings). Every installed theme's `routes/web.php` is registered, each wrapped in `['theme', 'referral']` (`routes/web.php:141-143`). The `theme` guard is `EnsureActiveTheme`, which looks up the matched route's *name* in `Themes::ROUTE_TEMPLATES` and 404s if the active theme ships no template for it. It is prepended ahead of `auth` in `bootstrap/app.php` on purpose, so a page the active theme doesn't have answers 404 rather than redirecting to login.

**Hard rules (each one is a test in `tests/Feature/Frontend/ThemeScopedRoutesTest.php`):**

- **A theme runs only its own code.** Themes share addresses and Laravel keeps one route per method + URI, so `Themes::registerRoutes()` records every theme's action per address (`themes` in the route's action) and `Themes::useActiveThemeRoute()` puts the active theme's controller and middleware back on `RouteMatched`. A theme that ships a template but no route for it is served by the neutral `SharedThemeController`; any other address the active theme never registered is a 404. A theme with a broken route file is reported and skipped. Never write `Themes::active() === '…'` in a shared controller: override the method in that theme's own controller. Tests: `ThemeIsolationTest`.
- **No template fallback between themes.** `Themes::view()` never falls back — a page the active theme has no template for does not exist on that site. `MenuItem::isRenderableByCurrentTheme()` applies the same rule, so nav links to such pages are dropped. Always render through `Themes::viewOrFail()` / `ThemeController::view()`; never hand-build a view name.
- **`Themes::ROUTE_TEMPLATES` is a hand-maintained mirror** of the route names across the theme route files: 17 entries (`home` → `views/index.blade.php`, `page`, `shop`, `products.show`, `shop.category`, `shop.brand`, `shop.tag`, `favorites`, `blog`, `blog.post`, `cart`, `checkout`, `checkout.confirmation`, `account.*`). A new route name absent from it is invisible to the guard and always kept in the nav. Every theme must register `home`.
- **All themes' route files are registered on purpose** — a theme's file is the whole description of that theme's site, but switching theme must not require rebuilding the route table, and `route('shop')` in shared code has to resolve. Don't "tidy" that loop into an active-theme-only load.
- **Route names shared between themes must mean the same method + URI everywhere.**
- **Storefront 404s render the active theme's own `errors/404.blade.php`** via `Themes::errorView(404)`; only storefront requests qualify (`Themes::isStorefrontRequest()` excludes admin/dealer/delivery hosts and `api/*`).

**Shared base classes stay in `app/Http/Controllers/Themes/`** — `ThemeController` (plus the `Renders*` concerns: `RendersHomePage`, `RendersStandalonePage`, `RendersCatalog`, `RendersProduct`, `RendersCart`, `RendersAccount`, `RendersBlog`). A theme's controllers extend `ThemeController` and `use` the concern they need. Not theme-prefixed — the traits belong to no one theme.

**CSS:** `vite.config.js` scans `themes/*/public/css/theme.css` and registers each as a Vite input named `theme-{slug}` (the slug is in the name because every file is called `theme.css` and same-basename inputs collapse into one entry). `Themes::storefrontEntry()` returns the active theme's own entry when it has one, else the catch-all `storefront.css`. `resources/css/base.css` imports Tailwind with `source(none)`, so **every `theme.css` must declare its own `@source`** — otherwise its templates render unstyled. The entry lives inside `public/`, so its `@source` is relative to `themes/{slug}/public/css/`: `'../../views'` is the templates folder (`'../..'` the theme folder) and `'../../../../resources/css/…'` the project root. Getting that one level wrong silently scans *every* theme, and Vite then collapses the three identical bundles into one shared chunk. Nothing needs a `npm run build` config edit when a theme is added — but a theme moved or added does need a rebuild, or `@vite` 404s on the stale manifest key.

**What a theme.css imports:** `resources/css/theme-shared.css` (tokens, shared storefront markup, and only the Flux stubs the storefront uses: ~110-160 KB per theme). `storefront-shared.css` adds all of Flux and the sign-in screens (~450 KB); only the catch-all and `split`, which draws the sign-in screens itself, use it. A theme template that uses another `flux:` component must `@source` its stub. The dealer and delivery panels load the admin bundle and the shared sign-in card loads `storefront.css` (`$assetBundle` in `partials/_head`), so no panel depends on the live theme. A theme with a body font of its own sets `"own_font": true` in `theme.json`.

**Assets:** `ThemeAssetController` serves `themes/{slug}/public/{path}` at `/themes/{slug}/{path}` — unknown theme → 404, `realpath()` must still sit under that theme's `public/` (traversal blocked), and the MIME type comes from a fixed allow-list. Don't symlink a theme's `public/` into the app's; the route is the only supported path. `css/theme.css` is the one file it refuses: it's a Tailwind *source* full of `@import`/`@source`, so served raw it does nothing — the compiled sheet is what reaches the page.

**theme.json layout:** manifest, global look and page groups are separate blocks.

```json
{ "name": "…", "version": "…", "author": "…", "default": false,
  "global": { "font": "system", "primary_color": "#045b30" },
  "pages":  { "home": { "label": "Home", "seo": 11, "hero": { "title": "…" } } } }
```

On disk it is nested; in memory (`ThemeSettings::all()/get()/text()/merge()`, the admin form's `settings.theme_*`, `theme_setting()`) it is still the flat `theme_{slug}_{field}` map — `ThemeSettings::flatten()`/`nest()` are exact inverses at the file edge, so templates and forms never changed. A field lands in `pages.{key}` when that page's form (`themes/{slug}/pages/{key}.blade.php`) declares it, else in `global`; inside a page the first word of the field name is its section (`hero_title` ⇄ `hero.title`); `{key}_seo` ⇄ `pages.{key}.seo`; `label` is the group's display name (so a theme may still have a `name` field). A file still written with flat `theme_*` keys is read as before and nested on its next write. Themes that list plain page slugs (`"pages": ["home", …]`, a *list*) keep the older page-row behaviour and store everything under `global`.

**Where saved values live:** `theme.json` is the theme's *defaults and manifest* — it travels with the code (git, deploys, the downloaded zip) and the admin screen never rewrites it, except for manifest keys (`name`, `version`, `sn`…). Everything the owner saves in Theme Settings / Page Settings goes to `storage/themes/{slug}.json` (same nested layout, settings only), read as `theme.json` ⊕ saved file (saved wins) in `ThemeSettings::all()`. So a deploy can replace `theme.json` without losing site data, the web user needs write access to `storage/` only (point it at a shared disk on several servers), and saves are read-modify-write under `flock`. `Themes::toZip()` packs the merged result back into the zip's `theme.json` (`ThemeSettings::export()`), and `ThemeBundle` adds `{slug}/_bundle/`: the uploaded images those values point at, plus the site-wide hero slides and promo banners for a theme whose `page-settings.blade.php` edits them. The installer puts the images in the Media Library, corrects their addresses in `theme.json`, fills the slider/banners only where the site has none of its own, and removes the folder. Deleting a theme deletes its saved file. On a server that already has values in `theme.json`, run `php artisan themes:move-settings` once *before* deploying this layout. Tests redirect the saved folder to a temp dir (`ThemeSettings::useOverlayPath()` in `tests/Pest.php`).

**Settings groups (Page Settings):** a theme whose `theme.json` `pages` is an object of groups gets *groups*, not pages: Home / About / FAQ are only names, never rows of the `pages` table, and Page Settings never creates, renames or edits a `Page`. Each group owns one form at `themes/{slug}/pages/{key}.blade.php` (bound to `settings.theme_{slug}_*` like `settings.blade.php`; keys discovered the same way) — write each section of it as its own `<x-admin-collapse-section>` — plus an SEO dropdown whose pick (a pages-table page's id, default = the seeded **Default** page, falling back to it if the stored page is gone) is stored as `pages.{key}.seo` (flat key `theme_{slug}_{key}_seo`). `ThemeSettings::groupSeoPage($theme, $key)` resolves the page; `RendersHomePage` hands it to the home template as `seoPage`. `Themes::manifest()['groups']` is null for plain-slug themes. Default and portfolio use groups; classic, modern and news still list page slugs.

**Theme Settings vs Page Settings:** Admin → Theme Settings has two cards. *Theme Settings* renders the theme's `settings.blade.php` and is the **global look only** (colours, typography). *Page Settings* (`Concerns\ManagesPageSettings`, mixed into the screen's component, one Save bar for both) lists the pages the theme has — the slugs in its `theme.json` `pages` list, in that order (`home_page` names the one that carries the theme's `page-settings.blade.php` editor, default `home`; a theme with no list falls back to what its templates can serve) — and edits the picked page's title and each CMS section's cards (image, title, subtitle, description, button label/link, text colour) and constant values. A theme's own home-page content (hero slider, intro, a portfolio's projects/skills…) goes in an optional `page-settings.blade.php` at the theme root, bound to the same `settings` / `repeaters` / `uploads` / `heroSlides` / `promo` bags; it is shown under Page Settings → Home, and its keys are discovered exactly like `settings.blade.php`'s. Templates that render CMS cards read `localizedCards()`, which now also returns `subtitle`, `button_label`, `button_url`, `text_color`.

**Settings:** theme settings live in the theme's own `theme.json`, never the `settings` table — `MANIFEST_KEYS` (`name`, `description`, `version`, `author`, `tags`, `no_index`, `sn`, `default`) are manifest, *everything else is a setting*, keys keep their `theme_{slug}_*` names. Read with the Blade helpers (`theme_setting()`, `theme_rows()`, `theme_color()`, `theme_manifest()`, `theme_json()`), each taking an optional trailing `$slug` so a non-active theme can read its own settings. `ThemeSettings::file()` rejects any slug outside `^[A-Za-z0-9_-]+$`, and an absent/empty/unparseable file reads as *no settings* rather than an error. Admin → Theme Settings renders the selected theme's `settings.blade.php` inline; its root element needs a `wire:key` or Alpine keeps whichever `x-data` was morphed in first.

**Download & delete**: both live in the three-dot menu on each Site Design card, not in a section of their own — one card is one theme — and every click there stops propagation, because the cards are `<label>` elements wrapping the radio and a button inside one without that toggles the theme as a side effect.

`Themes::toZip()` packs a folder into the one-top-level-folder shape the installer accepts, so a downloaded theme re-installs whole — the folder *is* the unit, so `database/` and `public/` are included, and only editor/OS droppings (`.DS_Store`, `Thumbs.db`, `._*`, `__MACOSX`, `.git`, `node_modules`) are skipped. Download is offered on *every* theme, bundled ones included; back one up before hand-editing it.

`Themes::delete()` is the reverse and refuses via `undeletableBecause()`, which returns the reason rather than a bool so the menu can print it in place of the action instead of greying out a button. Three things refuse it: the live theme, the last theme installed, and `themes/default` — the last only because its manifest sets `"default": true`, which no other bundled theme does. **Being bundled is not protection**: `ecommerce` and `portfolio` ship with the release and are deletable like anything else, because falling back to a specific folder is not the same as being able to lose it.

**A delete cannot undo a theme's migrations** — they ran on activation and have no down path in the folder, which is what the modal warns about. Both actions take a slug off the wire, and `themeToDelete` is a public property settable without the modal, so both go through `Themes::isInstalled()` first: `themes/../storage` is a real directory, and a well-formed-slug check alone would let it through to `File::deleteDirectory()` or a zip walk.

**Gotchas:** theme seeders are not auto-discovered — add them to `DatabaseSeeder`. `ThemeServiceProvider::boot()` runs before migrations during `migrate:fresh`, which is why it try/catches around `Themes::all()`. Creating a theme (Admin → Theme Settings → New Theme, `Themes::create()`) does **not** activate it; activation is a separate save, which first runs the theme's own `database/migrations/` (`Themes::migrate()`) and leaves the old theme live if they fail.

### Languages

The site's language is the `app_locale` setting; a visitor's pick (`?lang=bn`) lives in their session, and a panel user's pick is a cookie of the panel's host (`Locale::PANEL_COOKIE`), so switching the admin never changes the site. Mail to customers uses `Locale::forRecipient()`. Translatable content with no value in the reader's language falls back to the primary language, then to any (`AppServiceProvider`): never read it with `getTranslation(..., 'en', false)` on the storefront. Every string a theme prints goes through `__()` and needs an entry in `lang/bn.json` (`LanguageTest` fails otherwise); Translations → Scan source copies new strings into the editor. Theme headers include `frontend.partials._language-switcher` or draw their own.

### Settings Cache

`Setting::get($key)` is cached forever. Always use `Setting::set($key, $value)` (not direct `update()`) to write, as it busts the cache. If you update settings directly in migrations or seeders, manually call `Cache::forget("setting:{$key}")`.

**Config and route caches:** on production the scheduler's `cache:warm` rebuilds them whenever they are missing or older than `.env`, `config/`, or a route file. `Themes::forget()` clears the route cache, so call it after anything that adds or removes a theme folder.

### Default logo

`public/default/logo.svg` is the master (hexagon C with a `>`); `logo.png`, `logo.ico`, `logo.gif`, `loader.gif`, `public/favicon/*`, `public/codeware_logo.png` and `components/app-logo-icon` are the same mark. A site's own logo is set in Settings and wins over these.

### Migrations

**One migration file per table.** Each table's full final schema lives in a single `create_*_table` migration — never create separate `add_*`/`change_*`/`rename_*` migration files. To add/change a column, edit the table's existing create migration directly (then run `php artisan migrate:fresh` locally to replay).

Notes:
- All table migrations run in filename (timestamp) order, so FK-referenced tables must be created before their dependents (e.g. `pages` references `products`, so `pages` is timestamped after `products`).
- Blog categories use the `blog_categories` table (via `BlogCategory` model), not `categories`.
- If a schema change also needs a data backfill, put the `DB::table(...)` logic in the create migration too, or run a separate seeder.

### Frontend Stack (`codeware-frontend/`)

| Package | Purpose |
|---------|---------|
| Next.js 16 / React 19 | Framework |
| Tailwind CSS v4 | Styling |
| TanStack Query | Server state / data fetching |
| Zustand | Client state |
| Zod + React Hook Form | Form validation |
| @measured/puck | Visual page editor (tied to `puck_data` on Product) |
| Framer Motion | Animations |

## Testing Conventions

- Tests use **Pest v4** with `pestphp/pest-plugin-laravel`
- Organized by domain under `tests/Feature/`: `Auth/`, `Cms/`, `Products/`
- Factories support `->published()` and `->draft()` states for `Post`/`Product`
- Translatable factory fields pass both locales: `['title' => ['en' => 'English', 'bn' => '']]`
- API tests assert the `{data, meta}` envelope shape; single-resource tests assert `{data: {...}}`
