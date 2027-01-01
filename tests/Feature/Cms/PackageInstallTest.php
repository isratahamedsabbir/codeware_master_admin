<?php

use App\Livewire\Admin\ThemeSettings\Index as ThemeSettingsScreen;
use App\Models\Setting;
use App\Models\User;
use App\Support\PackageFolder;
use App\Support\Plugins;
use App\Support\Themes;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
    $this->work = sys_get_temp_dir().DIRECTORY_SEPARATOR.'package-install-'.getmypid();
    File::deleteDirectory($this->work);
});

afterEach(function () {
    File::swap(new Filesystem);
    File::deleteDirectory($this->work);
    File::deleteDirectory(Themes::path().'/unbuilt');
    File::deleteDirectory(Plugins::path().'/unbuilt-plugin');
    Themes::forget();
});

/** @param  array<string, string>  $files */
function packageZip(string $path, string $slug, array $files): string
{
    File::ensureDirectoryExists(dirname($path));
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($files as $name => $contents) {
        $zip->addFromString("{$slug}/{$name}", $contents);
    }
    $zip->close();

    return $path;
}

function installUnbuiltTheme(string $work)
{
    $zip = packageZip($work.'/unbuilt.zip', 'unbuilt', [
        'theme.json' => json_encode(['name' => 'Unbuilt']),
        'views/index.blade.php' => "<html><head>@include('partials._head')</head><body>unbuilt home</body></html>",
        'public/css/theme.css' => '/* not built */',
    ]);

    return Livewire::test(ThemeSettingsScreen::class)
        ->set('themeZip', UploadedFile::fake()->createWithContent('unbuilt.zip', file_get_contents($zip)))
        ->set('installPassword', 'password')
        ->call('installTheme');
}

it('copies a package when it cannot be renamed across disks', function () {
    File::ensureDirectoryExists($this->work.'/from/views');
    File::put($this->work.'/from/views/index.blade.php', 'home');
    File::partialMock()->shouldReceive('moveDirectory')->andReturn(false);

    PackageFolder::place($this->work.'/from', $this->work.'/to');

    expect(file_get_contents($this->work.'/to/views/index.blade.php'))->toBe('home');
});

it('says so when a theme cannot be put in place, and leaves nothing behind', function () {
    File::partialMock()->shouldReceive('moveDirectory')->andReturn(false)
        ->shouldReceive('copyDirectory')->andReturn(false);

    installUnbuiltTheme($this->work)->assertHasErrors('themeZip');

    expect(is_dir(Themes::path().'/unbuilt'))->toBeFalse();
});

it('says so when a plugin cannot be put in place', function () {
    $zip = packageZip($this->work.'/plugin.zip', 'unbuilt-plugin', [
        'plugin.json' => json_encode(['name' => 'Unbuilt Plugin']),
        'index.blade.php' => 'plugin',
    ]);
    File::partialMock()->shouldReceive('moveDirectory')->andReturn(false)
        ->shouldReceive('copyDirectory')->andReturn(false);

    expect(fn () => Plugins::installFromZip($zip))->toThrow(RuntimeException::class, 'writable');
});

it('keeps the site up on a theme whose stylesheet is not built', function () {
    if (! is_file(public_path('build/manifest.json'))) {
        $this->markTestSkipped('Needs a Vite build.');
    }

    installUnbuiltTheme($this->work)->assertHasNoErrors();

    expect(Themes::needsBuild('unbuilt'))->toBeTrue()
        ->and(Themes::builtStorefrontEntry('unbuilt'))->toBe('resources/css/storefront.css')
        ->and(Themes::needsBuild('default'))->toBeFalse()
        ->and(Themes::builtStorefrontEntry('default'))->toBe('themes/default/public/css/theme.css');

    Livewire::test(ThemeSettingsScreen::class)->assertSee('npm run build');

    Setting::set('site_theme', 'unbuilt');
    expect(view('theme-unbuilt::index')->render())->toContain('unbuilt home')->toContain('/build/assets/storefront-');
});
