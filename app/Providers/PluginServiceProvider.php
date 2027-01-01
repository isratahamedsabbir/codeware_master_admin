<?php

namespace App\Providers;

use App\Support\Plugins;
use Closure;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Wires every active plugin (see App\Support\Plugins) into the app: its views as
 * the plugin-{slug}:: namespace, its migrations, and its optional routes.php,
 * mounted on the admin host under /plugins/{slug}/ and admin.plugins.{slug}.*
 * behind the same auth + system-admin gates as the rest of the panel.
 */
class PluginServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! is_dir(Plugins::path())) {
            return;
        }

        // "Active" lives in the settings table, which may not exist yet on a
        // fresh checkout before the first migrate.
        try {
            $plugins = Plugins::all();
        } catch (\Throwable) {
            return;
        }

        foreach ($plugins as $slug => $plugin) {
            View::addNamespace(Plugins::viewNamespace($slug), $plugin['path']);

            if (! $plugin['active']) {
                continue;
            }

            if (is_dir($plugin['path'].'/migrations')) {
                $this->loadMigrationsFrom($plugin['path'].'/migrations');
            }

            if (is_file($plugin['path'].'/routes.php') && ! $this->app->routesAreCached()) {
                Route::middleware(['web', 'auth', 'admin', 'activity-log', 'can:access-admin-system'])
                    ->domain(config('app.admin_host'))
                    ->prefix("plugins/{$slug}")
                    ->name("admin.plugins.{$slug}.")
                    ->group(fn (Router $router) => $this->loadRoutes($router, $slug, $plugin['path'].'/routes.php'));
            }
        }
    }

    /**
     * A broken routes.php is reported and skipped: this runs while the app starts,
     * so anything it threw would take down the whole site, the admin panel included.
     */
    private function loadRoutes(Router $router, string $slug, string $file): void
    {
        $groups = $router->getGroupStack();

        try {
            require $file;
        } catch (\Throwable $e) {
            // A group the file left open would prefix every route registered after it.
            Closure::bind(fn () => $this->groupStack = $groups, $router, Router::class)();

            report(new \RuntimeException("The \"{$slug}\" plugin's routes could not be loaded: ".$e->getMessage(), 0, $e));
        }
    }
}
