<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Keeps the config and route caches of a live site built and fresh.
 *
 * Saving settings that live in .env, or installing or deleting a theme, clears
 * these caches so the change shows at once. Nothing used to build them again, so
 * the site stayed slower until the next deploy. The scheduler runs this every
 * minute; when nothing changed it only compares file times.
 */
class WarmCaches extends Command
{
    protected $signature = 'cache:warm';

    protected $description = 'Rebuild the config and route caches when they are missing or out of date';

    public function handle(): int
    {
        $config = [base_path('.env'), ...glob(config_path('*.php'))];

        if ($this->isStale($this->laravel->getCachedConfigPath(), $config)) {
            $this->call('config:cache');
        }

        // Routes read config (each panel's host) and one file per theme.
        $routes = [
            ...$config,
            base_path('bootstrap/app.php'),
            ...glob(base_path('routes/*.php')),
            base_path('themes'),
            ...glob(base_path('themes/*/routes/*.php')),
            ...glob(base_path('plugins/*/routes.php')),
        ];

        if ($this->isStale($this->laravel->getCachedRoutesPath(), $routes)) {
            $this->call('route:cache');
        }

        return self::SUCCESS;
    }

    /** @param  array<int, string>  $sources */
    private function isStale(string $cache, array $sources): bool
    {
        clearstatcache();

        if (! is_file($cache)) {
            return true;
        }

        return max(array_map(fn (string $file) => (int) @filemtime($file), $sources)) > filemtime($cache);
    }
}
