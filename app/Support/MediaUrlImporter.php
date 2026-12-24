<?php

namespace App\Support;

use App\Models\MediaLibrary;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Fetches a file from a web address into the Media Library ("upload by URL").
 *
 * Because the server makes the request, the address is untrusted input. Only
 * http(s) on the ordinary ports is followed, every host is resolved first and
 * refused if any address it resolves to is private, loopback or reserved (so the
 * form cannot be pointed at the machine's own network), the connection is pinned
 * to the address that was checked, redirects are followed by hand and re-checked
 * at each hop, the size is capped while downloading, and the file's type comes
 * from its bytes, never from the address or the Content-Type header.
 *
 * Every failure is a RuntimeException whose message is safe to show the admin.
 */
class MediaUrlImporter
{
    private const MAX_REDIRECTS = 3;

    /**
     * @param  list<string>  $allowedExtensions  stored extensions that may be imported
     * @param  ?int  $maxKb  one limit for every file, or null to use each type's own (Upload Settings)
     */
    public static function import(string $url, array $allowedExtensions, ?int $maxKb, ?int $userId): MediaLibrary
    {
        $tmp = tempnam(sys_get_temp_dir(), 'mediaurl');

        try {
            // The largest limit that could apply is the cap while downloading; the exact
            // per-type limit is checked once the real type is known.
            $cap = ($maxKb ?? max(array_map(fn ($t) => MediaRules::maxKb($t), MediaRules::TYPES))) * 1024;
            $final = self::download(trim($url), $tmp, $cap);

            $size = (int) filesize($tmp);
            if ($size === 0) {
                throw new RuntimeException('The address returned an empty file.');
            }

            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
            $extension = MediaRules::extensionForMime($mime, $allowedExtensions);

            // A zip is also what an Office file looks like: when archives are on, a zip is a zip.
            if (in_array($mime, MediaRules::mimesFor('zip'), true) && in_array('zip', $allowedExtensions, true)) {
                $extension = 'zip';
            }

            // Office files report as zip/octet-stream: too vague to trust from the web.
            if ($extension === null || (MediaRules::typeOf($extension) !== 'archive' && in_array($mime, ['application/zip', 'application/octet-stream', 'application/x-ole-storage', 'application/CDFV2'], true))) {
                throw new RuntimeException('That file type is not allowed here ('.($mime ?: 'unknown').').');
            }

            $limitKb = $maxKb ?? MediaRules::maxKbFor($extension);
            if ($size > $limitKb * 1024) {
                throw new RuntimeException('The file is larger than the '.round($limitKb / 1024, 1).' MB limit.');
            }

            $name = self::filename($final, $extension);
            $path = 'media/'.Str::uuid().'.'.$extension;
            Storage::disk('public')->put($path, fopen($tmp, 'rb'));

            return MediaLibraryUploader::store($path, $name, $mime, $size, $userId);
        } finally {
            @unlink($tmp);
        }
    }

    /** Follows up to MAX_REDIRECTS hops; returns the URL the file finally came from. */
    private static function download(string $url, string $sink, int $maxBytes): string
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$host, $port, $ip] = self::check($url);

            try {
                $response = Http::timeout(20)
                    ->connectTimeout(8)
                    ->withUserAgent('Mozilla/5.0 (compatible; MediaImporter)')
                    ->withOptions([
                        'sink' => $sink,
                        'allow_redirects' => false,
                        // Connect to the address that was just checked, not whatever
                        // the name resolves to a moment later.
                        'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]],
                        'progress' => function ($total, $downloaded) use ($maxBytes) {
                            if ($downloaded > $maxBytes || $total > $maxBytes) {
                                throw new RuntimeException('The file is larger than the '.round($maxBytes / 1048576).' MB limit.');
                            }
                        },
                    ])
                    ->get($url);
            } catch (RuntimeException $e) {
                throw $e;
            } catch (Throwable $e) {
                // A progress abort arrives wrapped by Guzzle; unwrap the size message.
                $previous = $e->getPrevious();
                if ($previous instanceof RuntimeException) {
                    throw $previous;
                }

                throw new RuntimeException('Could not download that address.');
            }

            if ($response->redirect()) {
                $next = $response->header('Location');
                if ($next === '') {
                    throw new RuntimeException('The address redirected nowhere.');
                }

                $url = self::resolveRedirect($url, $next);

                continue;
            }

            if (! $response->successful()) {
                throw new RuntimeException('The address answered with an error ('.$response->status().').');
            }

            return $url;
        }

        throw new RuntimeException('Too many redirects.');
    }

    /** @return array{0: string, 1: int, 2: string} host, port, the checked IP address */
    private static function check(string $url): array
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw new RuntimeException('That is not a valid web address.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Only http:// and https:// addresses can be imported.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('Addresses with a username or password are not allowed.');
        }

        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if (! in_array($port, [80, 443], true)) {
            throw new RuntimeException('Only the standard web ports (80 and 443) are allowed.');
        }

        $host = trim(strtolower($parts['host']), '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : self::resolve($host);

        if ($ips === []) {
            throw new RuntimeException('That host name could not be found.');
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('That address points to a private or reserved network and cannot be imported.');
            }
        }

        // IPv6 literals must be bracketed for CURLOPT_RESOLVE.
        $pinned = str_contains($ips[0], ':') ? "[{$ips[0]}]" : $ips[0];

        return [$host, $port, $pinned];
    }

    /** @return list<string> every IPv4 and IPv6 address the name resolves to */
    private static function resolve(string $host): array
    {
        $ips = gethostbynamel($host) ?: [];

        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            if (isset($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        return array_values(array_unique($ips));
    }

    private static function resolveRedirect(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $b = parse_url($base);
        $origin = $b['scheme'].'://'.$b['host'].(isset($b['port']) ? ':'.$b['port'] : '');

        if (str_starts_with($location, '//')) {
            return $b['scheme'].':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        return $origin.rtrim(dirname($b['path'] ?? '/'), '/').'/'.$location;
    }

    private static function filename(string $url, string $extension): string
    {
        $base = basename((string) parse_url($url, PHP_URL_PATH));
        $stem = Str::slug(pathinfo(urldecode($base), PATHINFO_FILENAME));

        return ($stem !== '' ? $stem : 'imported-file').'.'.$extension;
    }
}
