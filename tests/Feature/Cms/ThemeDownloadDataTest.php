<?php

use App\Livewire\Admin\ThemeSettings\Index as ThemeSettingsScreen;
use App\Models\User;
use App\Support\Themes;
use App\Support\ThemeSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    $this->folder = Themes::path().'/keeper';
    File::ensureDirectoryExists($this->folder.'/views');
    File::put($this->folder.'/views/index.blade.php', 'keeper home');
    File::put($this->folder.'/theme.json', json_encode(['name' => 'Keeper', 'global' => ['font' => 'system']]));
    Themes::forget();

    $this->saved = ThemeSettings::overlayFile('keeper');
    File::ensureDirectoryExists(dirname($this->saved));
});

afterEach(function () {
    File::deleteDirectory(Themes::path().'/keeper');
    Themes::forget();
});

function keeperZipJson(): array
{
    $path = Themes::toZip('keeper');
    $zip = new ZipArchive;
    $zip->open($path);
    $json = json_decode((string) $zip->getFromName('keeper/theme.json'), true);
    $zip->close();
    File::delete($path);

    return $json;
}

it('packs the saved values, Bangla and lists included, and installs them back', function () {
    $values = ['theme_keeper_title' => 'বাংলা শিরোনাম "উদ্ধৃতি" </script>', 'theme_keeper_items' => [['name' => 'এক', 'tags' => ['a', 'b']]], 'theme_keeper_blank' => '', 'theme_keeper_zero' => '0'];
    expect(ThemeSettings::merge('keeper', $values))->toBeTrue();

    $path = Themes::toZip('keeper');
    $bytes = file_get_contents($path);
    File::delete($path);
    expect(Themes::delete('keeper'))->toBeTrue();

    // Left over from some earlier theme of the same name: must not win.
    File::put($this->saved, json_encode(['global' => ['title' => 'stale']]));

    Livewire::test(ThemeSettingsScreen::class)
        ->set('themeZip', UploadedFile::fake()->createWithContent('keeper.zip', $bytes))
        ->set('installPassword', 'password')->call('installTheme')->assertHasNoErrors();

    expect(ThemeSettings::all('keeper'))->toMatchArray($values + ['theme_keeper_font' => 'system'])
        ->and(glob($this->saved.'.old-*'))->toHaveCount(1);
});

it('packs saved values even when the theme folder has no theme.json', function () {
    File::delete($this->folder.'/theme.json');
    File::put($this->saved, json_encode(['global' => ['title' => 'Only saved']]));
    Themes::forget();

    expect(keeperZipJson()['global']['title'])->toBe('Only saved');
});

it('refuses the download rather than leave settings out', function (string $where, string $contents) {
    File::put($where === 'saved' ? $this->saved : $this->folder.'/theme.json', $contents);

    Livewire::test(ThemeSettingsScreen::class)->call('downloadTheme', 'keeper')
        ->assertNoFileDownloaded()->assertHasErrors('themes')->assertSee('The theme was not downloaded');
})->with([
    'damaged saved file' => ['saved', '{"global": {"title": "cut o'],
    'empty saved file' => ['saved', ''],
    'damaged theme.json' => ['theme', '{"name": "Kee'],
]);
