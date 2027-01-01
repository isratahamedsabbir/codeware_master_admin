<?php

use App\Livewire\Admin\ThemeSettings\Index as ThemeSettingsScreen;
use App\Models\Setting;
use App\Models\User;
use App\Support\Themes;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
    Setting::set('site_theme', 'default');
});

afterEach(function () {
    File::deleteDirectory(Themes::path().'/migrator');
    Themes::forget();
});

// The migration writes a row rather than a table: MySQL commits on CREATE TABLE,
// which would end the transaction the test is rolled back with. Each has its own
// name: the migrator keeps a file it has loaded for the rest of the process.
function migratorTheme(string $name, string $body): void
{
    $folder = Themes::path().'/migrator';
    File::ensureDirectoryExists($folder.'/views');
    File::ensureDirectoryExists($folder.'/database/migrations');
    File::put($folder.'/views/index.blade.php', 'migrator home');
    File::put($folder.'/theme.json', json_encode(['name' => 'Migrator']));
    File::put($folder."/database/migrations/2026_01_01_000000_{$name}.php", '<?php return new class extends Illuminate\Database\Migrations\Migration { public function up(): void { '.$body.' } };');
    Themes::forget();
}

function activateMigrator(string $how)
{
    $screen = Livewire::test(ThemeSettingsScreen::class);

    return $how === 'card' ? $screen->call('saveTheme', 'migrator') : $screen->set('settings.site_theme', 'migrator')->call('save');
}

it('creates a theme\'s tables when it is made live, once', function (string $how) {
    migratorTheme("migrator_works_{$how}", 'Illuminate\Support\Facades\DB::table("settings")->insert(["key" => "migrator_ran", "value" => "1"]);');

    activateMigrator($how)->assertHasNoErrors();
    expect(Setting::get('site_theme'))->toBe('migrator');

    Setting::set('site_theme', 'default');
    activateMigrator($how)->assertHasNoErrors();

    expect(Setting::get('site_theme'))->toBe('migrator')
        ->and(Setting::query()->where('key', 'migrator_ran')->count())->toBe(1);
})->with(['card', 'form']);

it('keeps the old theme live when the tables cannot be created', function (string $how) {
    migratorTheme("migrator_fails_{$how}", 'throw new Exception("no");');

    activateMigrator($how)->assertHasErrors('themes')->assertSee('could not be created');

    expect(Setting::get('site_theme'))->toBe('default');
})->with(['card', 'form']);
