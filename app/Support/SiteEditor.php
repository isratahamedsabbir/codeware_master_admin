<?php

namespace App\Support;

use App\Models\CmsSection;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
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
 *
 * The flag is only a borrowed login: the link carries (encrypted) which admin and
 * which panel session minted it, and editing lasts no longer than that session.
 * Only the admin role may edit; logging out of the panel, letting the session
 * expire, or losing that role ends it.
 */
class SiteEditor
{
    public const SESSION_KEY = 'site_editor';

    /**
     * Site-wide settings (Settings → General) a theme prints in its header and footer.
     * They belong to the site, not to a theme, so they are the one thing the editor
     * may write outside `theme_{slug}_*`.
     */
    public const SITE_KEYS = ['site_name', 'site_tagline', 'contact_address', 'contact_phone', 'contact_email', 'home_promo_banner_1', 'home_promo_banner_2'];

    /** The ecommerce hero slider: a site-wide list setting (Settings, not a theme file). */
    public const HERO_KEY = 'home_hero_slides';

    /**
     * The two promo tiles beside the ecommerce hero. Each tile is a slot (0 or 1): its picture is
     * the site-wide `home_promo_banner_{n}` setting, its link the active theme's `promo_{n}_link`.
     */
    public const PROMO_KEY = 'home_promos';

    /** Row fields that are the same in every language (pictures, addresses, colours). */
    private const SHARED_FIELDS = ['image', 'icon', 'link', 'url', 'repo', 'button_url', 'text_color', 'tech'];

    /**
     * The language being edited when it is not the site's base one (`bn` while the page is
     * shown in Bangla), else null. A row stores its base copy under the plain field name and
     * the other language's copy beside it as `{field}_{code}`.
     */
    public static function locale(): ?string
    {
        $locale = app()->getLocale();

        return $locale !== config('app.fallback_locale') ? $locale : null;
    }

    /** Whether a row field has a copy per language. */
    public static function translatable(string $field): bool
    {
        return ! in_array($field, self::SHARED_FIELDS, true) && ! preg_match('/_[a-z]{2}$/', $field);
    }

    /** `title` becomes `title_bn` while editing in Bangla; a shared field, or the base language, keeps its name. */
    public static function localField(string $field): string
    {
        $locale = static::locale();

        return $locale && static::translatable($field) ? $field.'_'.$locale : $field;
    }

    /** A row as the visitor's language sees it: each filled `{field}_{code}` copy replaces the base one. */
    public static function localizeRow(array $row): array
    {
        $locale = static::locale();

        if (! $locale) {
            return $row;
        }

        foreach ($row as $field => $value) {
            if (is_string($field) && str_ends_with($field, '_'.$locale) && trim((string) $value) !== '') {
                $row[substr($field, 0, -strlen($locale) - 1)] = $value;
            }
        }

        return $row;
    }

    /** Whether `$name` is one of `$base`, or the other language's copy of a translatable one. */
    private static function allowedRowField(string $name, array $base): bool
    {
        if (in_array($name, $base, true)) {
            return true;
        }

        $locale = static::locale();

        return $locale !== null
            && str_ends_with($name, '_'.$locale)
            && in_array(substr($name, 0, -strlen($locale) - 1), $base, true)
            && static::translatable(substr($name, 0, -strlen($locale) - 1));
    }

    /** The fields of one card of a CMS section (Pages → sections), in the order a modal asks for them. */
    public const CMS_CARD_FIELDS = ['image', 'title', 'subtitle', 'description', 'button_label', 'button_url', 'text_color'];

    /** How long the storefront stays in editing mode without re-entering. */
    private const TTL_MINUTES = 240;

    /** Where active() keeps its answer for the rest of one request: a page asks for it on every editable text. */
    private const MEMO = 'site_editor_active';

    /** Signed storefront link that switches editing mode on for the logged-in admin. Valid for two minutes. */
    public static function enterUrl(): string
    {
        $root = rtrim((string) config('app.url'), '/');
        $grant = Crypt::encrypt(['user' => Auth::id(), 'session' => session()->getId()]);

        URL::forceRootUrl($root);

        try {
            return URL::temporarySignedRoute('site-editor.enter', now()->addMinutes(2), ['grant' => $grant]);
        } finally {
            URL::forceRootUrl(null);
        }
    }

    /** Call only for a request whose signature has been checked. */
    public static function enter(Request $request): void
    {
        $grant = Crypt::decrypt((string) $request->query('grant'));

        $request->session()->put(self::SESSION_KEY, $grant + ['until' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp()]);
        $request->attributes->remove(self::MEMO);
    }

    public static function leave(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
        $request->attributes->remove(self::MEMO);
    }

    public static function active(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        if (! $request->attributes->has(self::MEMO)) {
            $grant = $request->session()->get(self::SESSION_KEY);
            $active = is_array($grant) && static::stillGranted($request, $grant);

            if (! $active && $grant !== null) {
                $request->session()->forget(self::SESSION_KEY);
            }

            $request->attributes->set(self::MEMO, $active);
        }

        return $request->attributes->get(self::MEMO);
    }

    /** Whether the admin who opened the editor is still logged in to the panel and still allowed there. */
    private static function stillGranted(Request $request, array $grant): bool
    {
        if (($grant['until'] ?? 0) <= now()->getTimestamp() || empty($grant['user']) || empty($grant['session'])) {
            return false;
        }

        // Logout and expiry both leave nothing to read under the panel's session id.
        // Cloned because a handler remembers what it last read, and this one still
        // has the visitor's own session to write.
        if ((string) (clone $request->session()->getHandler())->read($grant['session']) === '') {
            return false;
        }

        $user = User::find($grant['user']);

        return $user !== null
            && ! $user->is_blocked
            && ! $user->hasInactiveRole()
            && Gate::forUser($user)->allows('access-admin-system');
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

    /**
     * A piece of theme text with a built-in wording: the owner's saved copy when
     * there is one, else `$default` (usually a translated __() string). Pair it
     * with attr('theme_{slug}_{name}') so it can be changed on the page.
     */
    public static function text(string $slug, string $name, string $default): string
    {
        return ThemeSettings::localized($slug, 'theme_'.$slug.'_'.$name) ?: $default;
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
    public static function list(string $key, string $label, array $fields, int $max = 12, array $defaults = [], string $tile = 'card', bool $open = false): string
    {
        if (! static::active(request())) {
            return '';
        }

        $fields = array_map(fn (array $f) => $f + ['tr' => static::translatable((string) ($f['name'] ?? '')) && ($f['type'] ?? 'text') !== 'media'], $fields);

        static::$lists[$key] ??= ['label' => $label, 'fields' => $fields, 'max' => $max];

        return ' data-edit-list="'.e($key).'" data-edit-defaults="'.e(json_encode((object) $defaults)).'"'.($tile === 'pill' ? ' data-edit-tile="pill"' : '').($open ? ' data-edit-open' : '');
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

    /** Marks a home banner slot: clicking it in the editor opens the advertisement picker. */
    public static function adSlot(int $slot): string
    {
        return static::active(request()) ? ' data-edit-ad="'.$slot.'"' : '';
    }

    public static function row(int $index): string
    {
        return static::active(request()) ? ' data-edit-row="'.$index.'"' : '';
    }

    /** The lists drawn on this request, with their current rows, for the editor's script. */
    public static function lists(): array
    {
        $slug = Themes::active();

        return collect(static::$lists)->map(fn (array $list, string $key) => $list + ['rows' => static::rowsOf($slug, $key)])->all();
    }

    /** The saved rows of a list: the hero slider's own setting, else a theme setting. */
    public static function rowsOf(string $slug, string $key): array
    {
        if ($key === self::HERO_KEY) {
            return HeroSlides::stored();
        }

        if ($key === self::PROMO_KEY) {
            return array_map(fn (int $n) => [
                'image' => (string) Setting::get('home_promo_banner_'.$n, ''),
                'link' => ThemeSettings::text($slug, 'theme_'.$slug.'_promo_'.$n.'_link'),
            ], [1, 2]);
        }

        if ($section = static::cmsSection($key)) {
            return array_values(array_filter((array) ($section->cards ?? []), 'is_array'));
        }

        return ThemeSettings::rows($slug, $key);
    }

    /** The CMS section a `cms_section_{id}` list key points at. */
    private static function cmsSection(string $key): ?CmsSection
    {
        return preg_match('/^cms_section_(\d+)$/', $key, $m) ? CmsSection::find((int) $m[1]) : null;
    }

    /**
     * Makes a CMS section's cards editable on the page: the container of the cards
     * (`cmsList($section)`), each card (`row($i)`), and each text in a card
     * (`attr('cms_section_{id}', $i, 'title')`). The section's own heading is
     * `attr('cms_section_{id}_name')`. Empty for ordinary visitors.
     */
    public static function cmsList(CmsSection $section, string $tile = 'card', array $defaults = []): string
    {
        return static::list('cms_section_'.$section->id, 'card', [
            ['name' => 'image', 'label' => 'Image', 'type' => 'media', 'size' => [600, 400]],
            ['name' => 'title', 'label' => 'Title'],
            ['name' => 'subtitle', 'label' => 'Subtitle'],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['name' => 'button_label', 'label' => 'Button label'],
            ['name' => 'button_url', 'label' => 'Button link'],
            ['name' => 'text_color', 'label' => 'Text colour (e.g. #045b30)'],
        ], 24, $defaults + ['title' => 'New card', 'description' => 'Write something about this.'], $tile);
    }

    /** A post's headline, editable where a theme prints it (the current language's copy). */
    public static function postTitle(Post $post): string
    {
        return static::attr('post_'.$post->id.'_title');
    }

    /** A blog category's name, editable where a theme prints it. */
    public static function categoryName(PostCategory $category): string
    {
        return static::attr('post_category_'.$category->id.'_name');
    }

    public static function cmsName(CmsSection $section): string
    {
        return static::attr('cms_section_'.$section->id.'_name');
    }

    public static function cmsText(CmsSection $section, int $card, string $field): string
    {
        return static::attr('cms_section_'.$section->id, $card, $field);
    }

    /**
     * Adds, changes or removes one row of a list setting. `$row` null appends.
     * Only lists an admin form declares (`setting-key`) can be touched, and a list
     * never grows past the `:max` that form declares.
     */
    public static function saveRow(string $key, ?int $row, array $values, bool $delete): bool
    {
        $slug = Themes::active();
        if ($key === self::PROMO_KEY) {
            return static::savePromo($slug, $row, $values, $delete);
        }

        $hero = $key === self::HERO_KEY;
        $cms = static::cmsSection($key);

        if (! $hero && ! $cms) {
            if (! preg_match('/^theme_'.preg_quote($slug, '/').'_[a-z0-9_]+$/', $key)) {
                return false;
            }

            $forms = static::forms($slug);

            if (! str_contains($forms, 'setting-key="'.$key.'"')) {
                return false;
            }
        }

        if ($hero) {
            $max = HeroSlides::MAX;
        } elseif ($cms) {
            $max = 24;
        } else {
            $max = preg_match('/setting-key="'.preg_quote($key, '/').'"[^>]*?:max="(\d+)"/s', $forms, $m) ? (int) $m[1] : 24;
        }

        $rows = static::rowsOf($slug, $key);

        $clean = [];
        foreach ($values as $name => $value) {
            if (is_string($name) && preg_match('/^[a-z_]+$/', $name) && is_scalar($value) && (! $hero || static::allowedRowField($name, array_keys(HeroSlides::blank()))) && (! $cms || static::allowedRowField($name, self::CMS_CARD_FIELDS))) {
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

        if ($hero) {
            Setting::set(self::HERO_KEY, json_encode(array_values(array_map(HeroSlides::normalize(...), $rows))));

            return true;
        }

        if ($cms) {
            return $cms->update(['cards' => array_values($rows)]);
        }

        return ThemeSettings::merge($slug, [$key => array_values($rows)]);
    }

    /** Writes one promo slot (see PROMO_KEY); a delete empties the slot, an add fills the first empty one. */
    private static function savePromo(string $slug, ?int $row, array $values, bool $delete): bool
    {
        $rows = static::rowsOf($slug, self::PROMO_KEY);

        if ($row === null && ! $delete) {
            $row = collect($rows)->search(fn (array $r) => $r['image'] === '');
        }

        if (! is_int($row) || ! isset($rows[$row])) {
            return false;
        }

        $n = $row + 1;
        $new = $delete ? ['image' => '', 'link' => ''] : [
            'image' => mb_substr(trim((string) ($values['image'] ?? $rows[$row]['image'])), 0, 2000),
            'link' => mb_substr(trim((string) ($values['link'] ?? $rows[$row]['link'])), 0, 2000),
        ];

        Setting::set('home_promo_banner_'.$n, $new['image']);

        return ThemeSettings::merge($slug, ['theme_'.$slug.'_promo_'.$n.'_link' => $new['link']]);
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

        if ($row === null && in_array($key, self::SITE_KEYS, true)) {
            // A blank text disappears from the page with nothing left to click to
            // bring it back. Only a banner picture may be cleared.
            if ($value === '' && ! str_starts_with($key, 'home_promo_banner_')) {
                return null;
            }

            Setting::set($key, $value);

            return $key;
        }

        if ($row === null && $value !== '' && preg_match('/^post_(category_)?(\d+)_(title|name)$/', $key, $m)) {
            $model = $m[1] === 'category_' ? PostCategory::find((int) $m[2]) : Post::find((int) $m[2]);
            $column = $m[1] === 'category_' ? 'name' : 'title';

            if (! $model || $m[3] !== $column) {
                return null;
            }

            // The copy being read: the visitor's language, which is what the page printed.
            $model->setTranslation($column, app()->getLocale(), mb_substr($value, 0, 255));

            return $model->save() ? $key : null;
        }

        if ($row === null && preg_match('/^cms_section_(\d+)_name$/', $key, $m)) {
            $section = CmsSection::find((int) $m[1]);

            return $section && $value !== '' && $section->update(['name' => mb_substr($value, 0, 255)]) ? $key : null;
        }

        if ($row !== null && $field !== null && in_array($field, self::CMS_CARD_FIELDS, true) && ($section = static::cmsSection($key))) {
            $cards = array_values((array) ($section->cards ?? []));

            if (! isset($cards[$row])) {
                return null;
            }

            $cards[$row][static::localField($field)] = $value;

            return $section->update(['cards' => $cards]) ? $key : null;
        }

        if ($key === self::HERO_KEY && $row !== null && $field !== null && array_key_exists($field, HeroSlides::blank())) {
            $slides = HeroSlides::stored();

            if (! isset($slides[$row])) {
                return null;
            }

            $slides[$row][static::localField($field)] = $value;
            Setting::set(self::HERO_KEY, json_encode($slides));

            return $key;
        }

        if (! preg_match('/^theme_'.preg_quote($slug, '/').'_[a-z0-9_]+$/', $key)) {
            return null;
        }

        if ($row === null && in_array($key, array_column(static::colorFields($slug), 'name'), true)) {
            // A colour is a hex value, or blank for "the theme's own".
            if ($value !== '' && ! preg_match('/^#[0-9a-fA-F]{3,8}$/', $value)) {
                return null;
            }

            return ThemeSettings::merge($slug, [$key => $value]) ? $key : null;
        }

        if ($row === null && in_array($key, array_column(static::toggleFields($slug), 'name'), true)) {
            // A switch is "1" or "0", nothing else.
            return in_array($value, ['0', '1'], true) && ThemeSettings::merge($slug, [$key => $value]) ? $key : null;
        }

        $forms = static::forms($slug);

        if ($row === null) {
            if (! str_contains($forms, 'settings.'.$key.'"') && ! str_contains($forms, 'upload-key="'.$key.'"')) {
                return null;
            }

            // As above: a text stays filled; a picture or the font may go back to the theme's own.
            if ($value === '' && $key !== ThemeSettings::keyFor('font') && ! str_contains($forms, 'upload-key="'.$key.'"')) {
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

        $rows[$row][static::localField($field)] = $value;

        return ThemeSettings::merge($slug, [$key => $rows]) ? $key : null;
    }

    /**
     * The colours a theme lets its owner change, from the theme's own `site-editor.json`
     * (`colors`: key, group, label, hint, default, var — the CSS custom property or
     * properties that carry it). The theme declares them, so the editor needs no
     * knowledge of any one theme, and a colour not listed there cannot be written.
     *
     * @return list<array<string, mixed>>
     */
    public static function colorFields(?string $slug = null): array
    {
        $slug ??= Themes::active();
        $file = Themes::path().'/'.$slug.'/site-editor.json';

        if (! preg_match('/^[A-Za-z0-9_-]+$/', $slug) || ! is_file($file)) {
            return [];
        }

        $fields = json_decode((string) file_get_contents($file), true)['colors'] ?? [];

        return collect($fields)
            ->filter(fn ($f) => is_array($f) && preg_match('/^[a-z0-9_]+$/', (string) ($f['key'] ?? '')) && preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) ($f['default'] ?? '')))
            ->map(fn (array $f) => [
                'name' => 'theme_'.$slug.'_'.$f['key'],
                'group' => (string) ($f['group'] ?? 'Colours'),
                'label' => (string) ($f['label'] ?? $f['key']),
                'hint' => (string) ($f['hint'] ?? ''),
                'default' => $f['default'],
                'vars' => array_values(array_filter((array) ($f['var'] ?? []), fn ($v) => preg_match('/^--[a-z0-9-]+$/i', (string) $v))),
            ])
            ->values()
            ->all();
    }

    /** Switches every theme gets in the editor bar's Settings menu (a theme may list more in its site-editor.json). */
    public const GLOBAL_TOGGLES = [
        ['key' => 'logo', 'label' => 'Logo icon', 'hint' => 'The logo image in the header', 'default' => true],
        ['key' => 'brand_text', 'label' => 'Site name', 'hint' => 'The site name text in the header', 'default' => true],
    ];

    /**
     * On/off switches a theme offers in the editor bar, from the theme's `site-editor.json`
     * (`toggles`: key, label, hint, default). Stored as "1" / "0" under theme_{slug}_{key}, so
     * the theme's templates read them like any other setting. A switch not listed cannot be written.
     * A theme with no use for a global switch lists its key with `"hidden": true`.
     *
     * @return list<array{name: string, label: string, hint: string, default: bool}>
     */
    public static function toggleFields(?string $slug = null): array
    {
        $slug ??= Themes::active();
        $file = Themes::path().'/'.$slug.'/site-editor.json';

        if (! preg_match('/^[A-Za-z0-9_-]+$/', $slug)) {
            return [];
        }

        if (! is_file($file)) {
            $file = null;
        }

        $own = collect($file ? (json_decode((string) file_get_contents($file), true)['toggles'] ?? []) : []);
        $hidden = $own->filter(fn ($t) => is_array($t) && ! empty($t['hidden']))->pluck('key')->all();

        return collect(static::GLOBAL_TOGGLES)
            ->merge($own)
            ->reject(fn ($t) => is_array($t) && in_array($t['key'] ?? null, $hidden, true))
            ->filter(fn ($t) => is_array($t) && preg_match('/^[a-z0-9_]+$/', (string) ($t['key'] ?? '')))
            ->map(fn (array $t) => [
                'name' => 'theme_'.$slug.'_'.$t['key'],
                'label' => (string) ($t['label'] ?? $t['key']),
                'hint' => (string) ($t['hint'] ?? ''),
                'default' => (bool) ($t['default'] ?? true),
            ])
            ->values()
            ->all();
    }

    /** Whether one of the theme's switches is on right now (its saved value, else its default). */
    public static function toggleOn(string $slug, string $key): bool
    {
        foreach (static::toggleFields($slug) as $t) {
            if ($t['name'] === 'theme_'.$slug.'_'.$key) {
                $saved = ThemeSettings::text($slug, $t['name']);

                return $saved === '' ? $t['default'] : $saved === '1';
            }
        }

        return true;
    }

    /** The switches with their current state, for the editor bar; null when the theme has none. */
    public static function togglePicker(): ?array
    {
        $slug = Themes::active();
        $fields = static::toggleFields($slug);

        if ($fields === []) {
            return null;
        }

        return array_map(fn (array $t) => $t + ['on' => static::toggleOn($slug, substr($t['name'], strlen('theme_'.$slug.'_')))], $fields);
    }

    /** Colour fields with the value each has right now ('' = the theme's default), for the editor's palette. */
    public static function colorPicker(): ?array
    {
        $slug = Themes::active();
        $fields = static::colorFields($slug);

        if ($fields === []) {
            return null;
        }

        return array_map(function (array $f) use ($slug) {
            $v = ThemeSettings::text($slug, $f['name']);

            return $f + ['value' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : ''];
        }, $fields);
    }

    /**
     * The typefaces this theme can be set in, for the editor's font picker: null when
     * the theme's admin forms declare no font setting. Each option carries the CSS stack
     * and @font-face sources it needs, so a pick can be previewed on the page before saving.
     *
     * @return array{key: string, value: string, options: list<array<string, mixed>>}|null
     */
    public static function fontPicker(): ?array
    {
        $slug = Themes::active();
        $key = ThemeSettings::keyFor('font');

        if (! str_contains(static::forms($slug), 'settings.'.$key.'"')) {
            return null;
        }

        $stacks = ThemeFont::stacks();

        return [
            'key' => $key,
            'value' => ThemeFont::normalize(ThemeSettings::text($slug, $key)),
            'options' => collect(ThemeFont::options())->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
                'stack' => ThemeFont::stackFor($value),
                'faces' => ThemeFont::facesFor($value),
            ])->values()->all(),
        ];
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
