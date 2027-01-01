<?php

use App\Http\Controllers\Themes\SharedThemeController;
use App\Models\Setting;
use App\Support\Themes;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/*
| Themes share addresses (/, /blog, /shop) and Laravel keeps one route per
| address, so each page must still be run by the active theme's own code.
*/

beforeEach(function () {
    $this->withoutVite();
});

it('runs the active theme own controller for an address every theme has', function (string $theme) {
    Setting::set('site_theme', $theme);

    $this->get('/')->assertOk();

    expect(Route::current()->getControllerClass())
        ->toBe('Themes\\'.Str::studly($theme).'\\Controllers\\HomeController');
})->with(fn () => array_values(array_filter(scandir(dirname(__DIR__, 3).'/themes'), fn ($dir) => $dir[0] !== '.')));

it('follows a theme switch without rebuilding the route table', function () {
    foreach (['news', 'video', 'company', 'news'] as $theme) {
        Setting::set('site_theme', $theme);
        $this->get('/');

        expect(Route::current()->getControllerClass())->toBe('Themes\\'.Str::studly($theme).'\\Controllers\\HomeController');
    }
});

it('does not serve an address only another theme registered', function () {
    Setting::set('site_theme', 'default');

    $this->get('/studio')->assertNotFound();
    $this->get('/projects')->assertNotFound();
});

it('serves a theme without controllers through the shared one, not another theme', function () {
    $folder = base_path('themes/bare_probe');

    try {
        File::ensureDirectoryExists($folder.'/views');
        File::put($folder.'/views/index.blade.php', 'bare home');
        Themes::forget();
        Setting::set('site_theme', 'bare_probe');

        $this->get('/')->assertOk()->assertSee('bare home');
        expect(Route::current()->getControllerClass())->toBe(SharedThemeController::class);

        $this->get('/shop')->assertNotFound();
    } finally {
        File::deleteDirectory($folder);
        Themes::forget();
    }
});

it('keeps every other theme working when one theme has a broken route file', function () {
    $folder = base_path('themes/broken_probe');

    try {
        File::ensureDirectoryExists($folder.'/routes');
        File::put($folder.'/routes/web.php', '<?php this is not php');
        Themes::forget();
        $this->refreshApplication();
        $this->withoutVite();

        expect(Route::has('home'))->toBeTrue()
            ->and(Route::has('shop'))->toBeTrue();
    } finally {
        File::deleteDirectory($folder);
        Themes::forget();
    }
});

it('names no theme in the shared storefront controllers', function () {
    $code = collect(File::allFiles(app_path('Http/Controllers/Themes')))->map->getContents()->implode('');

    expect($code)->not->toMatch('/Themes::active\(\)\s*===/');
});

it('answers 304 for a theme file the browser already has', function () {
    $etag = $this->get('/themes/company/img/tech/react.svg')->assertOk()->headers->get('ETag');

    $this->get('/themes/company/img/tech/react.svg', ['If-None-Match' => $etag])->assertStatus(304);
});
