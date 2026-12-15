<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Whether the companion pages of posts, products, services and categories are
 * listed on Admin → Pages. Each of those records owns a `pages` row, which used
 * to clutter that screen; every module's own list now carries a Yes/No for it
 * (setting `pages_list_{type}`, default yes). Standalone pages are always listed.
 */
class PagesListing
{
    /** Page::$type values that can be hidden from the Pages screen. */
    public const TYPES = [
        'post' => 'Post',
        'product' => 'Product',
        'service' => 'Service',
        'product_category' => 'Product Category',
        'post_category' => 'Post Category',
    ];

    /** Page type => Features key that must be on for the type to be listed. */
    private const FEATURES = [
        'post' => 'blog',
        'post_category' => 'blog',
        'product' => 'products',
        'product_category' => 'products',
        'service' => 'services',
    ];

    public static function shown(string $type): bool
    {
        if (! array_key_exists($type, self::TYPES)) {
            return true;
        }

        // A type whose module is switched off under Features never belongs here.
        if (isset(self::FEATURES[$type]) && ! Features::enabled(self::FEATURES[$type])) {
            return false;
        }

        return filter_var(Setting::get('pages_list_'.$type, true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function set(string $type, bool $show): void
    {
        if (array_key_exists($type, self::TYPES)) {
            Setting::set('pages_list_'.$type, $show ? '1' : '0');
        }
    }

    /** @return array<int, string> */
    public static function hiddenTypes(): array
    {
        return array_values(array_filter(array_keys(self::TYPES), fn (string $type) => ! self::shown($type)));
    }
}
