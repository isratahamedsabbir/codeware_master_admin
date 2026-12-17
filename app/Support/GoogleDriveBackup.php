<?php

namespace App\Support;

use Google\Client;
use Google\Service\Drive;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;
use Masbug\Flysystem\GoogleDriveAdapter;

/**
 * Uploads a finished backup file to Google Drive. Credentials come from .env
 * (GOOGLE_DRIVE_CLIENT_ID / _CLIENT_SECRET / _REFRESH_TOKEN / _FOLDER_ID) and
 * are exposed as the `google` filesystem disk (config/filesystems.php).
 */
class GoogleDriveBackup
{
    public static function isConfigured(): bool
    {
        return filled(config('filesystems.disks.google.clientId'))
            && filled(config('filesystems.disks.google.clientSecret'))
            && filled(config('filesystems.disks.google.refreshToken'));
    }

    /** Registers the `google` driver — called from AppServiceProvider::boot(). */
    public static function register(): void
    {
        Storage::extend('google', function ($app, array $config) {
            $client = new Client;
            $client->setClientId($config['clientId']);
            $client->setClientSecret($config['clientSecret']);
            $client->refreshToken($config['refreshToken']);

            // The adapter's root argument is a folder *name*; an id has to go in as
            // sharedFolderId. No folder set = the top level of My Drive.
            $options = filled($config['folder'] ?? null) ? ['sharedFolderId' => $config['folder']] : [];

            $adapter = new GoogleDriveAdapter(new Drive($client), null, $options);

            return new FilesystemAdapter(new Filesystem($adapter), $adapter, $config);
        });
    }

    /** Streams $localPath to Drive as $name; returns the name stored. */
    public static function upload(string $localPath, string $name): string
    {
        $stream = fopen($localPath, 'rb');

        try {
            Storage::disk('google')->writeStream($name, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $name;
    }
}
