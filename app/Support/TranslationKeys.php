<?php

namespace App\Support;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

/**
 * The texts the code prints through __(), and where: behind `translations:scan` and the
 * "Website / Admin panel" filter of the Translations screen.
 */
class TranslationKeys
{
    /** The language the texts are written in, in the code: it never needs translating. */
    public const LANGUAGE = 'en';

    private const CACHE_KEY = 'translations:website-keys';

    private const ALL_CACHE_KEY = 'translations:all-keys';

    /**
     * Matches __('key'), __("key"), @lang('key'), trans('key') and trans_choice('key') —
     * first argument only. Keys containing an unescaped matching quote are not supported
     * (and never occur in practice for UI strings).
     */
    private const PATTERN = '/(?:__|trans_choice|trans|@lang)\(\s*([\'"])((?:\\\\.|(?!\1).)+)\1/s';

    /** @return array<int, string> every text in the code */
    public static function all(): array
    {
        return self::in([
            resource_path('views'),
            app_path(),
            base_path('routes'),
            base_path('themes'),
            base_path('plugins'),
        ]);
    }

    /** @return array<int, string> the texts a visitor or customer can see */
    public static function website(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addDay(), fn () => self::in([
            ...File::glob(base_path('themes/*/views')),
            ...File::glob(base_path('themes/*/Controllers')),
            ...File::glob(base_path('themes/*/Support')),
            resource_path('views/frontend'),
            resource_path('views/livewire/frontend'),
            resource_path('views/components/storefront'),
            resource_path('views/components/errors'),
            resource_path('views/pages/auth'),
            resource_path('views/emails'),
            resource_path('views/invoices'),
            app_path('Livewire/Frontend'),
            app_path('Http/Controllers/Themes'),
            app_path('Services'),
            app_path('Mail'),
        ]));
    }

    /**
     * How many texts in the code the Translations list does not have yet. Letter case is
     * ignored: an older `translations` table cannot hold both spellings of a key.
     */
    public static function newCount(): int
    {
        $all = Cache::remember(self::ALL_CACHE_KEY, now()->addDay(), fn () => self::all());
        $known = Translation::distinct()->pluck('key');

        return collect($all)->filter(fn (string $key) => mb_strlen($key) <= 191)->map(fn (string $key) => mb_strtolower($key))->unique()
            ->diff($known->map(fn (string $key) => mb_strtolower($key)))
            ->count();
    }

    public static function flush(): void
    {
        Cache::forget(self::ALL_CACHE_KEY);
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private static function in(array $paths): array
    {
        $paths = array_filter($paths, fn (string $path) => File::isDirectory($path));
        $keys = [];

        if ($paths === []) {
            return [];
        }

        foreach (Finder::create()->files()->in($paths)->name('*.php') as $file) {
            preg_match_all(self::PATTERN, $file->getContents(), $matches);

            foreach ($matches[2] as $index => $raw) {
                $key = self::unescape($raw, $matches[1][$index]);

                // Skip config-style / dotted group keys and interpolated keys — those are
                // file-based or dynamic, not admin-editable UI strings.
                if ($key !== '' && ! str_contains($key, '$') && ! preg_match('/^[a-z0-9_-]+(\.[a-z0-9_.-]+)+$/i', $key)) {
                    $keys[$key] = true;
                }
            }
        }

        return array_map('strval', array_keys($keys));
    }

    private static function unescape(string $raw, string $quote): string
    {
        $key = str_replace(['\\'.$quote, '\\\\'], [$quote, '\\'], $raw);

        // Only a double-quoted PHP string turns \n into a line break.
        return $quote === '"' ? str_replace('\n', "\n", $key) : $key;
    }
}
