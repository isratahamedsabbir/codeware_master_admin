<?php

namespace App\Support;

use App\Models\MediaLibrary;
use App\Models\Setting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * The pictures (and, for a theme that draws them, the hero slider and promo
 * banners) that travel with a theme's zip.
 *
 * A theme's settings hold only the *addresses* of its images; the files are in
 * the Media Library and the slider/banners in the settings table, so a zip of
 * the folder alone opens on another site with broken pictures. The download puts
 * them in {slug}/_bundle/ (bundle.json + media/), and the installer takes them
 * out again: files into the Media Library, addresses corrected, and the folder
 * removed. Slides and banners are only filled in on a site that has none of its
 * own.
 */
final class ThemeBundle
{
    public const DIR = '_bundle';

    public const FILE = 'bundle.json';

    /** Public-disk folders a theme's pictures come from. Anything else there (customer documents, signatures…) never leaves in a zip. */
    private const SOURCES = ['media/', 'posts/', 'theme-uploads/'];

    private const PROMOS = ['home_promo_banner_1', 'home_promo_banner_2'];

    /**
     * Everything to add to a theme's zip, and the addresses that could not be.
     *
     * `files` maps a name inside the bundle to its absolute path on this site.
     *
     * @param  string|null  $themeJson  the theme.json going into the zip
     * @param  int  $room  bytes left before the package is too big to install
     * @param  int  $slots  files left before it holds too many to install
     * @return array{files: array<string, string>, json: string|null, missing: list<string>, skipped: list<string>}
     */
    public static function collect(string $slug, ?string $themeJson, int $room, int $slots): array
    {
        $uses = self::homeBanners($slug);
        $slides = $uses['slides'] && ! self::slidesAreEmpty() ? HeroSlides::stored() : [];
        $promos = [];

        foreach ($uses['promos'] ? self::PROMOS : [] as $key) {
            $image = trim((string) Setting::get($key, ''));

            if (! self::isPlaceholder($image)) {
                $promos[$key] = $image;
            }
        }

        $urls = [];
        $note = function (string $url) use (&$urls): string {
            $urls[$url] = true;

            return $url;
        };

        self::walk([json_decode((string) $themeJson), $slides, $promos], $note);

        $files = $entries = $missing = $skipped = [];
        $byPath = [];
        $room -= 262144; // bundle.json itself
        $slots -= 2;

        foreach (array_keys($urls) as $url) {
            $relative = self::relativePath($url);

            if ($relative === null) {
                continue; // another site's picture: its address works anywhere
            }

            if (isset($byPath[$relative])) {
                $entries[$byPath[$relative]]['urls'][] = $url;

                continue;
            }

            $absolute = self::localFile($relative);

            if ($absolute === null) {
                $missing[] = $url;

                continue;
            }

            $size = (int) filesize($absolute);

            if ($size > $room || $slots < 1) {
                $skipped[] = $url;

                continue;
            }

            $name = sprintf('media/%04d.%s', count($files) + 1, strtolower(pathinfo($relative, PATHINFO_EXTENSION)));
            $media = MediaLibrary::where('path', $relative)->first();
            $files[$name] = $absolute;
            $byPath[$relative] = $name;
            $entries[$name] = [
                'path' => $relative,
                'name' => $media->original_filename ?? basename($relative),
                'alt' => $media?->alt_text,
                'urls' => [$url],
            ];
            $room -= $size;
            $slots--;
        }

        $json = $entries === [] && $slides === [] && $promos === [] ? null : json_encode(
            ['files' => (object) $entries, 'hero_slides' => $slides, 'promos' => (object) $promos],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );

        return ['files' => $files, 'json' => $json, 'missing' => $missing, 'skipped' => $skipped];
    }

    /**
     * Unpacks the bundle of a theme that was just put in place, then removes it
     * from the theme's folder. Never throws: the theme itself is installed, and a
     * picture that could not be brought over is reported, not fatal.
     *
     * @return array{media: int, failed: int, slides: bool, promos: bool} what was brought over
     */
    public static function restore(string $slug): array
    {
        $result = ['media' => 0, 'failed' => 0, 'slides' => false, 'promos' => false];
        $dir = Themes::path().'/'.$slug.'/'.self::DIR;

        if (! is_dir($dir)) {
            return $result;
        }

        try {
            $bundle = json_decode((string) @file_get_contents($dir.'/'.self::FILE), true);
            $bundle = is_array($bundle) ? $bundle : [];
            $map = [];

            foreach (self::list($bundle['files'] ?? null) as $name => $entry) {
                $path = null;

                try {
                    $path = is_array($entry) ? self::import($slug, $dir, (string) $name, $entry) : null;
                } catch (\Throwable $e) {
                    report($e);
                }

                if ($path === null) {
                    $result['failed']++;

                    continue;
                }

                $result['media']++;

                foreach (self::list($entry['urls'] ?? null) as $url) {
                    if (is_string($url)) {
                        $map[$url] = '/storage/'.$path;
                    }
                }
            }

            $correct = fn (string $url): string => $map[$url] ?? $url;
            self::correctThemeJson($slug, $correct);

            // A slide whose picture did not make it keeps its text, not a dead address.
            $banner = fn (string $url): string => $map[$url]
                ?? (str_starts_with($url, '/storage/') && self::localFile((string) self::relativePath($url)) === null ? '' : $url);

            $uses = self::homeBanners($slug);
            $result['slides'] = $uses['slides'] && self::restoreSlides(self::list($bundle['hero_slides'] ?? null), $banner);
            $result['promos'] = $uses['promos'] && self::restorePromos(self::list($bundle['promos'] ?? null), $banner);
        } catch (\Throwable $e) {
            report($e);
            $result['failed'] = max(1, $result['failed']);
        } finally {
            File::deleteDirectory($dir);
        }

        return $result;
    }

    /** One line for the admin about what restore() did; '' when there was nothing to do. */
    public static function describe(array $result): string
    {
        $done = array_filter([
            $result['media'] > 0 ? $result['media'].' '.($result['media'] === 1 ? 'image' : 'images') : '',
            $result['slides'] ? 'the hero slider' : '',
            $result['promos'] ? 'the promo banners' : '',
        ]);

        return ($done === [] ? '' : ' Brought over '.implode(', ', $done).'.')
            .($result['failed'] > 0 ? ' '.$result['failed'].' bundled file(s) could not be added (type or size not allowed here, or storage is not writable).' : '');
    }

    /**
     * Puts one bundled file in the public disk and the Media Library; returns its
     * path there. The type is read from the contents, and the name is ours: neither
     * is taken from the package.
     */
    private static function import(string $slug, string $dir, string $name, array $entry): ?string
    {
        $file = $dir.'/'.$name;

        if (! preg_match('#^media/[0-9]+\.[a-z0-9]+$#', $name) || ! is_file($file)) {
            return null;
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        $extension = MediaRules::extensionForMime($mime);
        $size = (int) filesize($file);

        if ($extension === null || $size > MediaRules::maxKbFor($extension) * 1024) {
            return null;
        }

        $hash = (string) hash_file('sha256', $file);

        // The same site, or one that already has this picture: use the one there.
        $original = is_string($entry['path'] ?? null) ? $entry['path'] : '';
        $existing = self::localFile($original);

        if ($existing !== null && hash_file('sha256', $existing) === $hash) {
            return $original;
        }

        $path = 'media/theme-'.$slug.'/'.substr($hash, 0, 32).'.'.$extension;
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            $stream = fopen($file, 'rb');

            try {
                if ($stream === false || $disk->put($path, $stream) === false) {
                    return null;
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        if (! MediaLibrary::where('path', $path)->exists()) {
            $original = is_string($entry['name'] ?? null) ? basename(str_replace('\\', '/', $entry['name'])) : '';

            // It left the other site as it looked there, so no second watermark.
            $media = MediaLibraryUploader::store($path, mb_substr($original, 0, 200) ?: basename($path), $mime, $size, auth()->id(), watermark: false);

            if (is_string($entry['alt'] ?? null) && $entry['alt'] !== '') {
                $media->update(['alt_text' => mb_substr($entry['alt'], 0, 250)]);
            }
        }

        return $path;
    }

    /** Points the addresses in the installed theme's theme.json at this site's files. */
    private static function correctThemeJson(string $slug, callable $correct): void
    {
        $file = Themes::path().'/'.$slug.'/'.ThemeSettings::FILE;
        $before = is_file($file) ? json_decode((string) file_get_contents($file)) : null;

        if (! is_object($before)) {
            return;
        }

        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;
        $was = json_encode($before, $flags);
        $now = json_encode(self::walk($before, $correct), $flags);

        if ($now !== false && $now !== $was && File::put($file, $now, true) === false) {
            throw new \RuntimeException("The image addresses in {$slug}'s theme.json could not be updated.");
        }

        ThemeSettings::forget($slug);
    }

    private static function restoreSlides(array $slides, callable $correct): bool
    {
        $slides = array_slice(array_map(HeroSlides::normalize(...), array_filter($slides, is_array(...))), 0, HeroSlides::MAX);

        if ($slides === [] || ! self::slidesAreEmpty()) {
            return false;
        }

        $slides = self::walk($slides, $correct);
        Setting::set('home_hero_slides', json_encode($slides));
        Setting::set('home_hero_image', $slides[0]['image'] ?? '');

        return true;
    }

    private static function restorePromos(array $promos, callable $correct): bool
    {
        $done = false;

        foreach (self::PROMOS as $key) {
            $image = $promos[$key] ?? null;

            // Each banner on its own: one the owner has set stays, an empty one is filled.
            if (! is_string($image) || ! self::isPlaceholder((string) Setting::get($key, ''))) {
                continue;
            }

            $image = self::replaceUrls($image, $correct);

            if ($image !== '') {
                Setting::set($key, $image);
                $done = true;
            }
        }

        return $done;
    }

    /**
     * Whether the theme draws the site-wide hero slider / promo banners: it does
     * when its Page Settings form edits them.
     *
     * @return array{slides: bool, promos: bool}
     */
    private static function homeBanners(string $slug): array
    {
        $form = Themes::path().'/'.$slug.'/page-settings.blade.php';
        $source = is_file($form) ? (string) file_get_contents($form) : '';

        return ['slides' => str_contains($source, 'heroSlides.'), 'promos' => str_contains($source, 'promo.')];
    }

    /** True when the site's slider is still blank or the picture it was seeded with. */
    private static function slidesAreEmpty(): bool
    {
        foreach (HeroSlides::stored() as $slide) {
            $image = $slide['image'];
            unset($slide['image']);

            if (! self::isPlaceholder($image) || array_filter($slide, fn ($text) => $text !== '') !== []) {
                return false;
            }
        }

        return true;
    }

    private static function isPlaceholder(string $image): bool
    {
        return trim($image) === '' || str_starts_with(trim($image), '/default/');
    }

    /** Runs every uploaded-file address in a tree of values through $callback. */
    private static function walk(mixed $value, callable $callback): mixed
    {
        if (is_string($value)) {
            return self::replaceUrls($value, $callback);
        }

        if (is_array($value)) {
            return array_map(fn ($item) => self::walk($item, $callback), $value);
        }

        if (is_object($value)) {
            foreach (get_object_vars($value) as $key => $item) {
                $value->{$key} = self::walk($item, $callback);
            }
        }

        return $value;
    }

    /** A value that is one address, or text/HTML with addresses in it. */
    private static function replaceUrls(string $text, callable $callback): string
    {
        if (! str_contains($text, '/storage/')) {
            return $text;
        }

        // A lone address may have spaces in the file name.
        if (preg_match('#^(?:https?://[^/\s]+)?/storage/[^"\'<>\r\n?\#]+\.[A-Za-z0-9]{2,5}$#', $text)) {
            return $callback($text);
        }

        return preg_replace_callback(
            '#(?:https?://[^/\s"\'<>]+|(?<![\w./-]))/storage/[^\s"\'<>()?\#\\\\,;]+#',
            fn (array $match) => $callback($match[0]),
            $text,
        ) ?? $text;
    }

    /** The public-disk path of an address on this site; null for another site's. */
    private static function relativePath(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (is_string($host)) {
            $own = array_map(
                fn ($address) => strtolower((string) parse_url((string) $address, PHP_URL_HOST)),
                [config('app.url'), Storage::disk('public')->url('x'), url('/')],
            );

            if (! in_array(strtolower($host), $own, true)) {
                return null;
            }
        }

        return rawurldecode(substr($url, strpos($url, '/storage/') + strlen('/storage/')));
    }

    /** The file behind a public-disk path, when it is one a theme may carry. */
    private static function localFile(string $relative): ?string
    {
        if (str_contains($relative, "\0")
            || preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $relative)
            || MediaRules::typeOf(pathinfo($relative, PATHINFO_EXTENSION)) === null
            || ! collect(self::SOURCES)->contains(fn ($folder) => str_starts_with($relative, $folder))) {
            return null;
        }

        $root = realpath(Storage::disk('public')->path(''));
        $file = realpath(Storage::disk('public')->path($relative));

        return $root !== false && $file !== false && is_file($file) && is_readable($file)
            && str_starts_with($file, rtrim($root, '/\\').DIRECTORY_SEPARATOR) ? $file : null;
    }

    private static function list(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
