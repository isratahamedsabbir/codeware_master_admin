<?php

namespace App\Support;

/**
 * The home page of a theme as an ordered list of sections, each its own partial.
 *
 * A theme lists the sections it can show in `themes/{slug}/sections.php`: a map of
 * key => ['label', 'view', 'description'?, 'feature'?] in its *default* order, where
 * `view` is the partial inside the theme's `views/` folder (the file that draws the
 * section) and `feature` optionally names a Settings → Features switch the section
 * needs. The owner then drags them into a different order, or hides one, in Theme
 * Settings → Page Settings → Home; that choice is saved with the theme's other
 * settings as `theme_{slug}_home_sections` — a list of {key, enabled} rows.
 *
 * The home template does not name its sections any more, it loops over views():
 *
 *     @foreach (\App\Support\HomeSections::views('modern_ecommerce') as $homeSectionView)
 *         @include($homeSectionView)
 *     @endforeach
 *
 * Saved data never has to agree with the registry: a saved key the theme no longer
 * ships is dropped, and a section the theme gained since the owner last saved shows
 * up at the end, switched on. A theme with no sections.php has no sections to
 * arrange (ordered() is empty) and keeps whatever its template does by hand.
 */
class HomeSections
{
    public const FIELD = 'home_sections';

    /**
     * What the theme says it can show, in default order. Read from the theme's own
     * file on every call (it is a tiny array) so a hand edit takes effect at once.
     *
     * @return array<string, array{label: string, view: string, description: string, feature: ?string}>
     */
    public static function registry(string $slug): array
    {
        if (! ThemeSettings::isValidSlug($slug) || ! Themes::isInstalled($slug)) {
            return [];
        }

        $file = Themes::path().'/'.$slug.'/sections.php';
        $declared = is_file($file) ? include $file : [];
        $registry = [];

        foreach (is_array($declared) ? $declared : [] as $key => $section) {
            if (! is_string($key) || ! is_array($section) || ! is_string($section['view'] ?? null)) {
                continue;
            }

            $registry[$key] = [
                'label' => (string) ($section['label'] ?? ucwords(str_replace(['-', '_'], ' ', $key))),
                'view' => $section['view'],
                'description' => (string) ($section['description'] ?? ''),
                'feature' => isset($section['feature']) ? (string) $section['feature'] : null,
            ];
        }

        return $registry;
    }

    /**
     * Every section in the owner's order, with whether it is switched on — what the
     * admin list shows.
     *
     * @return list<array{key: string, label: string, view: string, description: string, feature: ?string, enabled: bool}>
     */
    public static function ordered(string $slug): array
    {
        $registry = static::registry($slug);
        $saved = ThemeSettings::get($slug, static::FIELD);
        $ordered = [];

        foreach (is_array($saved) ? $saved : [] as $row) {
            $key = is_array($row) ? ($row['key'] ?? null) : null;

            if (is_string($key) && isset($registry[$key]) && ! isset($ordered[$key])) {
                $ordered[$key] = $registry[$key] + ['key' => $key, 'enabled' => filter_var($row['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN)];
            }
        }

        // A section the owner has never seen goes right after the one before it in the
        // theme's own order, not at the bottom: a theme that adds a section between two
        // others should not have it land after the footer-side sections of a saved order.
        $previous = null;

        foreach ($registry as $key => $section) {
            if (! isset($ordered[$key])) {
                $new = [$key => $section + ['key' => $key, 'enabled' => true]];
                $at = $previous === null ? 0 : array_search($previous, array_keys($ordered), true) + 1;
                $ordered = array_slice($ordered, 0, $at, true) + $new + array_slice($ordered, $at, null, true);
            }

            $previous = $key;
        }

        return array_values($ordered);
    }

    /**
     * The view names to include, in order: switched on, and with the feature it
     * needs (if any) enabled. Namespaced, so the template can @include them as-is.
     * An empty list when the theme ships no sections.php.
     *
     * @return list<string>
     */
    public static function views(string $slug): array
    {
        $views = [];

        foreach (static::ordered($slug) as $section) {
            if ($section['enabled'] && ($section['feature'] === null || Features::enabled($section['feature']))) {
                $views[] = Themes::viewNamespace($slug).'::'.$section['view'];
            }
        }

        return $views;
    }

    /**
     * Save an order and which sections are on. $order is the section keys top to
     * bottom; $disabled the keys switched off. Keys the theme does not ship are
     * ignored, and a section left out of $order keeps its place after the rest.
     *
     * @param  list<string>  $order
     * @param  list<string>  $disabled
     */
    public static function save(string $slug, array $order, array $disabled = []): bool
    {
        $registry = static::registry($slug);
        $keys = array_values(array_unique(array_filter($order, fn ($key) => is_string($key) && isset($registry[$key]))));
        $keys = array_merge($keys, array_diff(array_keys($registry), $keys));

        $rows = array_map(fn (string $key) => ['key' => $key, 'enabled' => ! in_array($key, $disabled, true)], $keys);

        return ThemeSettings::merge($slug, [ThemeSettings::keyFor(static::FIELD, $slug) => $rows]);
    }

    /** Forget the owner's arrangement: the theme's own default order, everything on. */
    public static function reset(string $slug): bool
    {
        return static::save($slug, array_keys(static::registry($slug)));
    }
}
