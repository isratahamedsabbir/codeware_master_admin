<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

/** The last step of a theme or plugin install: the unpacked folder into its place. */
final class PackageFolder
{
    /**
     * A rename cannot cross disks (many servers keep /tmp on its own), so that
     * case copies instead. A failed copy leaves nothing half-installed behind.
     *
     * @throws RuntimeException with a message safe to show the admin
     */
    public static function place(string $from, string $to): void
    {
        if (File::moveDirectory($from, $to)) {
            return;
        }

        try {
            $copied = File::copyDirectory($from, $to);
        } catch (Throwable $e) {
            report($e);
            $copied = false;
        }

        if (! $copied) {
            File::deleteDirectory($to);

            throw new RuntimeException('Could not copy the files into place. Check that the '.basename(dirname($to)).' folder is writable.');
        }
    }
}
