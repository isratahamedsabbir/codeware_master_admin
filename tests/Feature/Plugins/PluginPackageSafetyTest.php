<?php

use App\Livewire\Admin\Plugins\Index;
use App\Models\Setting;
use App\Models\User;
use App\Providers\PluginServiceProvider;
use App\Support\Plugins;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
    File::deleteDirectory(Plugins::path().'/probe');
    Plugins::flush();
});

afterEach(function () {
    File::deleteDirectory(Plugins::path().'/probe');
    Plugins::flush();
});

/** @param  array<string, string>  $files */
function probePlugin(array $files = [], array $manifest = []): void
{
    $files += [
        'plugin.json' => json_encode($manifest + ['name' => 'Probe', 'settings' => ['title' => 'default', 'rate' => 1.0, 'list' => []]]),
        'index.blade.php' => '<div>probe screen</div>',
    ];

    foreach ($files as $name => $contents) {
        $file = Plugins::path().'/probe/'.$name;
        File::ensureDirectoryExists(dirname($file));
        File::put($file, $contents);
    }

    Plugins::flush();
}

it('carries saved settings through download, delete and install', function () {
    probePlugin(['.DS_Store' => 'junk', 'deep/বাংলা.txt' => 'ok']);
    $values = ['title' => 'আমার "শিরোনাম"', 'rate' => 2.5, 'list' => ['a', 'b']];
    Plugins::saveSettings('probe', $values);

    $zip = Plugins::toZip('probe');
    Plugins::delete('probe');
    Plugins::installFromZip($zip);
    File::delete($zip);

    expect(Plugins::settings('probe'))->toBe($values)
        ->and(File::get(Plugins::path().'/probe/deep/বাংলা.txt'))->toBe('ok')
        ->and(is_file(Plugins::path().'/probe/.DS_Store'))->toBeFalse();
});

it('refuses the download when the saved settings are damaged', function () {
    probePlugin();
    Setting::set(Plugins::settingsKey('probe'), '{"title": "cut');

    Livewire::test(Index::class)->call('downloadPlugin', 'probe')
        ->assertNoFileDownloaded()->assertHasErrors('plugins');
});

it('starts a package fresh and inactive after its folder was removed by hand', function () {
    probePlugin();
    $zip = Plugins::toZip('probe');
    Plugins::setActive('probe', true);
    Plugins::saveSettings('probe', ['title' => 'stale']);
    File::deleteDirectory(Plugins::path().'/probe');
    Plugins::flush();

    Plugins::installFromZip($zip);
    File::delete($zip);

    expect(Plugins::settings('probe')['title'])->toBe('default')
        ->and(Plugins::find('probe')['active'])->toBeFalse();
});

it('does not let a package make itself permanent', function () {
    probePlugin([], ['default' => true]);
    $zip = Plugins::toZip('probe');
    File::deleteDirectory(Plugins::path().'/probe');
    Plugins::flush();

    Plugins::installFromZip($zip);
    File::delete($zip);

    expect(Plugins::find('probe')['active'])->toBeFalse()
        ->and(Plugins::delete('probe'))->toBeTrue();
});

// The migration writes a row rather than a table: MySQL commits on CREATE TABLE,
// which would end the transaction the test is rolled back with. Each has its own name:
// the migrator keeps a file it has loaded for the rest of the process.
function probeMigration(string $name, string $body): array
{
    return ["migrations/2026_01_01_000000_{$name}.php" => '<?php return new class extends Illuminate\Database\Migrations\Migration { public function up(): void { '.$body.' } };'];
}

it('runs the migrations once, on activation', function () {
    probePlugin(probeMigration('probe_works', 'Illuminate\Support\Facades\DB::table("settings")->insert(["key" => "probe_ran", "value" => "1"]);'));
    $ran = fn () => Setting::query()->where('key', 'probe_ran')->count();

    expect($ran())->toBe(0);

    Livewire::test(Index::class)->call('toggle', 'probe')->assertHasNoErrors()
        ->call('toggle', 'probe')->call('toggle', 'probe')->assertHasNoErrors();

    expect($ran())->toBe(1)->and(Plugins::find('probe')['active'])->toBeTrue();
});

it('leaves a plugin off when its migrations fail', function () {
    probePlugin(probeMigration('probe_fails', 'throw new Exception("no");'));

    Livewire::test(Index::class)->call('toggle', 'probe')->assertHasErrors('plugins');

    expect(Plugins::find('probe')['active'])->toBeFalse();
});

it('starts without a plugin whose routes file is broken', function (string $routes) {
    probePlugin(['routes.php' => $routes]);
    Plugins::setActive('probe', true);

    (new PluginServiceProvider(app()))->boot();

    expect(Route::getGroupStack())->toBe([]);
})->with([
    'an exception inside a group' => '<?php Route::prefix("x")->group(function () { throw new Exception("broken"); });',
    'a syntax error' => '<?php Route::get(',
]);

it('mounts a working routes file on the admin host', function () {
    probePlugin(['routes.php' => '<?php Route::get("hello", fn () => "hi")->name("hello"); $router->get("two", fn () => "two")->name("two");']);
    Plugins::setActive('probe', true);

    (new PluginServiceProvider(app()))->boot();
    Route::getRoutes()->refreshNameLookups();

    $this->get(route('admin.plugins.probe.hello'))->assertOk()->assertSee('hi');
    expect(Route::has('admin.plugins.probe.two'))->toBeTrue();
});

it('keeps the admin panel up when a header is broken', function (string $header) {
    probePlugin(['header.blade.php' => $header]);
    Plugins::setActive('probe', true);

    $this->get(route('admin.plugin-settings'))->assertOk()->assertSee('Probe')->assertSee('</html>', false)
        ->assertDontSee('half drawn');
})->with([
    'an unknown function' => 'half drawn {{ no_such_function() }}',
    'inside a component' => '<x-admin-section-card icon="clock" title="half drawn">{{ no_such_function() }}</x-admin-section-card>',
    'a syntax error' => 'half drawn @php if ( @endphp',
]);

it('shows a working header', function () {
    probePlugin(['header.blade.php' => '<i>probe header</i>']);
    Plugins::setActive('probe', true);

    $this->get(route('admin.plugin-settings'))->assertOk()->assertSee('<i>probe header</i>', false);
});

it('clears the cached routes when a plugin is switched', function () {
    probePlugin();
    $_ENV['APP_ROUTES_CACHE'] = $_SERVER['APP_ROUTES_CACHE'] = 'storage/framework/testing/probe-routes.php';
    $file = app()->getCachedRoutesPath();

    try {
        foreach ([true, false] as $active) {
            File::put($file, '<?php');
            app()->forgetInstance('routes.cached');
            Plugins::setActive('probe', $active);
            expect(is_file($file))->toBeFalse();
        }
    } finally {
        unset($_ENV['APP_ROUTES_CACHE'], $_SERVER['APP_ROUTES_CACHE']);
        File::delete($file);
        app()->forgetInstance('routes.cached');
    }
});
