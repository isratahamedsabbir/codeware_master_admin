<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

/** What installing and activating a theme and a plugin have in common. */
final class PackageFolder
{
    /**
     * Runs a package's own migrations that have not run yet, and no others. Called
     * before it is made active, so it is never live without its tables.
     *
     * @throws RuntimeException with a message safe to show the admin
     */
    public static function migrate(string $path, string $name): void
    {
        if (! is_dir($path)) {
            return;
        }

        try {
            $failed = Artisan::call('migrate', ['--path' => [$path], '--realpath' => true, '--force' => true]) !== 0;
        } catch (Throwable $e) {
            report($e);
            $failed = true;
        }

        if ($failed) {
            throw new RuntimeException("The database tables of \"{$name}\" could not be created, so it was not activated. The reason is in the log.");
        }
    }

    /**
     * The last step of an install: the unpacked folder into its place.
     *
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
