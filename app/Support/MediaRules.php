<?php

namespace App\Support;

use App\Models\Setting;

/**
 * What the site accepts as an upload — one place, edited at Media Library →
 * Upload Settings and read by every upload path (the picker modal and the
 * Media Library page, the chunked endpoint for big files, upload by URL, the
 * admin API, the post video field and the visitor video upload on the Video
 * theme).
 *
 * The admin chooses which extensions are on and each type's size limit, but only
 * from CATALOGUE below: every entry there has the bytes it must really contain
 * (finfo mime types), and nothing executable or script-capable (php, html, svg,
 * js ...) is in it, so no setting can turn the public disk into a code drop.
 */
class MediaRules
{
    public const TYPES = ['image', 'document', 'video', 'audio', 'archive'];

    /** Ceiling on any single file, whatever is typed in the settings (the chunk endpoint's hard cap). */
    public const MAX_MB = 500;

    /**
     * extension => [type, mime types finfo may report for a real file of that kind].
     *
     * @var array<string, array{0: string, 1: list<string>}>
     */
    public const CATALOGUE = [
        'jpg' => ['image', ['image/jpeg']],
        'jpeg' => ['image', ['image/jpeg']],
        'png' => ['image', ['image/png']],
        'gif' => ['image', ['image/gif']],
        'webp' => ['image', ['image/webp']],
        'avif' => ['image', ['image/avif']],
        'bmp' => ['image', ['image/bmp', 'image/x-ms-bmp']],

        'pdf' => ['document', ['application/pdf']],
        'doc' => ['document', ['application/msword', 'application/x-ole-storage', 'application/CDFV2']],
        'docx' => ['document', ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream']],
        'xls' => ['document', ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/msword']],
        'xlsx' => ['document', ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream']],
        'ppt' => ['document', ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2']],
        'pptx' => ['document', ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream']],
        'txt' => ['document', ['text/plain']],
        'csv' => ['document', ['text/csv', 'text/plain', 'application/csv']],

        'mp4' => ['video', ['video/mp4', 'video/quicktime']],
        'webm' => ['video', ['video/webm']],
        'mov' => ['video', ['video/quicktime', 'video/mp4']],
        'ogv' => ['video', ['video/ogg', 'application/ogg']],

        'mp3' => ['audio', ['audio/mpeg', 'audio/mp3']],
        'wav' => ['audio', ['audio/x-wav', 'audio/wav', 'audio/vnd.wave']],
        'ogg' => ['audio', ['audio/ogg', 'application/ogg']],

        'zip' => ['archive', ['application/zip', 'application/x-zip-compressed']],
        'rar' => ['archive', ['application/x-rar', 'application/vnd.rar', 'application/x-rar-compressed']],
        '7z' => ['archive', ['application/x-7z-compressed']],
        'gz' => ['archive', ['application/gzip', 'application/x-gzip']],
        'tar' => ['archive', ['application/x-tar']],
    ];

    private const DEFAULT_EXTENSIONS = [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
        'video' => ['mp4'],
        'audio' => ['mp3'],
        'archive' => ['zip', 'rar', '7z'],
    ];

    private const DEFAULT_MAX_MB = ['image' => 10, 'document' => 10, 'video' => 500, 'audio' => 50, 'archive' => 100];

    /** @return list<string> the catalogue's extensions of one type, for the settings screen */
    public static function catalogue(string $type): array
    {
        return array_keys(array_filter(self::CATALOGUE, fn ($row) => $row[0] === $type));
    }

    /** @return list<string> extensions currently switched on for a type */
    public static function extensions(string $type): array
    {
        $saved = Setting::get("media_{$type}_extensions");

        $list = $saved === null || $saved === ''
            ? ($saved === '' ? [] : self::DEFAULT_EXTENSIONS[$type])
            : array_map('trim', explode(',', (string) $saved));

        return array_values(array_filter(
            array_unique(array_map('strtolower', $list)),
            fn ($ext) => (self::CATALOGUE[$ext][0] ?? null) === $type,
        ));
    }

    /** @return list<string> every extension switched on, all types */
    public static function allExtensions(): array
    {
        return array_merge(...array_map(fn ($type) => self::extensions($type), self::TYPES));
    }

    public static function maxMb(string $type): int
    {
        $saved = Setting::get("media_{$type}_max_mb");

        return $saved === null || $saved === ''
            ? self::DEFAULT_MAX_MB[$type]
            : max(1, min(self::MAX_MB, (int) $saved));
    }

    public static function maxKb(string $type): int
    {
        return self::maxMb($type) * 1024;
    }

    /** The type an extension belongs to, or null when it is not in the catalogue. */
    public static function typeOf(string $extension): ?string
    {
        return self::CATALOGUE[strtolower($extension)][0] ?? null;
    }

    /** True when the extension is switched on. */
    public static function allows(string $extension): bool
    {
        return in_array(strtolower($extension), self::allExtensions(), true);
    }

    /** Size limit in KB for the file with this extension (0 when it is not allowed). */
    public static function maxKbFor(string $extension): int
    {
        $type = self::typeOf($extension);

        return $type !== null && self::allows($extension) ? self::maxKb($type) : 0;
    }

    /** @return list<string> finfo mime types a real file with this extension may have */
    public static function mimesFor(string $extension): array
    {
        return self::CATALOGUE[strtolower($extension)][1] ?? [];
    }

    /** The extension a detected mime type belongs to, among those switched on; null when none. */
    public static function extensionForMime(string $mime, ?array $within = null): ?string
    {
        $within ??= self::allExtensions();

        foreach ($within as $ext) {
            // jpeg and jpg are one format; prefer "jpg" unless only "jpeg" is on.
            if ($ext === 'jpeg' && in_array('jpg', $within, true)) {
                continue;
            }

            if (in_array($mime, self::mimesFor($ext), true)) {
                return $ext;
            }
        }

        return null;
    }

    /**
     * Laravel rules for a file field restricted to the types given (all when none):
     * the extensions that are on, and the largest limit among them.
     *
     * @param  list<string>  $types
     * @return list<string>
     */
    public static function fileRule(array $types = self::TYPES): array
    {
        $extensions = array_merge(...array_map(fn ($t) => self::extensions($t), $types));
        $max = max([1, ...array_map(fn ($t) => self::maxKb($t), $types)]);

        return ['file', 'mimes:'.($extensions === [] ? 'none' : implode(',', $extensions)), 'max:'.$max];
    }

    /** Value for an <input accept>, for the given types. */
    public static function accept(array $types = self::TYPES): string
    {
        return collect($types)
            ->flatMap(fn ($t) => self::extensions($t))
            ->map(fn ($e) => '.'.$e)
            ->implode(',');
    }

    /** Short human description, e.g. "MP4, WEBM — max 500 MB". */
    public static function describe(string $type): string
    {
        $exts = array_map('strtoupper', self::extensions($type));

        return ($exts === [] ? 'None allowed' : implode(', ', $exts)).' — max '.self::maxMb($type).' MB';
    }
}
