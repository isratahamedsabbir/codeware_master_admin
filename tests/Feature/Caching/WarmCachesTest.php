<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

it('does nothing while both caches are fresh', function () {
    // Relative to the project: Laravel only takes a leading slash as absolute.
    $relative = 'storage/framework/testing/warm-'.getmypid();
    $dir = base_path($relative);
    File::ensureDirectoryExists($dir);

    // Both caches go to a scratch folder, never to the real bootstrap/cache.
    foreach (['APP_CONFIG_CACHE' => "{$relative}/config.php", 'APP_ROUTES_CACHE' => "{$relative}/routes.php"] as $key => $path) {
        $_ENV[$key] = $_SERVER[$key] = $path;
    }

    try {
        expect(app()->getCachedConfigPath())->toBe(base_path("{$relative}/config.php"));

        File::put("{$dir}/config.php", '<?php return [];');
        File::put("{$dir}/routes.php", '<?php');
        touch("{$dir}/config.php", time() + 60);
        touch("{$dir}/routes.php", time() + 60);

        Artisan::call('cache:warm');
        expect(trim(Artisan::output()))->toBe('');
    } finally {
        unset($_ENV['APP_CONFIG_CACHE'], $_SERVER['APP_CONFIG_CACHE'], $_ENV['APP_ROUTES_CACHE'], $_SERVER['APP_ROUTES_CACHE']);
        File::deleteDirectory($dir);
    }
});
