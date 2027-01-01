<?php

use App\Livewire\Admin\ThemeSettings\Index as ThemeSettingsScreen;
use App\Models\MediaLibrary;
use App\Models\Setting;
use App\Models\User;
use App\Support\HeroSlides;
use App\Support\ThemeBundle;
use App\Support\Themes;
use App\Support\ThemeSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
    Storage::fake('public');

    $folder = Themes::path().'/bundler';
    File::ensureDirectoryExists($folder.'/views');
    File::put($folder.'/views/index.blade.php', 'bundler home');
    File::put($folder.'/page-settings.blade.php', '{{-- heroSlides.0.image promo.0.image --}}');
    File::put($folder.'/theme.json', json_encode(['name' => 'Bundler', 'global' => ['font' => 'system']]));
    Themes::forget();
});

afterEach(function () {
    File::deleteDirectory(Themes::path().'/bundler');
    Themes::forget();
});

function bundlerPicture(string $path, int $width): string
{
    $file = UploadedFile::fake()->image('a.png', $width, 10);
    $bytes = file_get_contents($file->getRealPath());
    Storage::disk('public')->put($path, $bytes);

    return $bytes;
}

/** Downloads the theme, deletes it, and empties storage: the next install is on "another site". */
function bundlerMovesSite(?array &$leftOut = null): string
{
    $path = Themes::toZip('bundler', $leftOut);
    $bytes = file_get_contents($path);
    File::delete($path);
    Themes::delete('bundler');
    Storage::disk('public')->deleteDirectory('media');
    MediaLibrary::query()->delete();
    Setting::set('home_hero_slides', '');
    Setting::set('home_hero_image', '/default/hero-bg.svg');
    Setting::set('home_promo_banner_1', '/default/promo-banner-1.svg');
    Setting::set('home_promo_banner_2', '');

    return $bytes;
}

function installBundler(string $bytes)
{
    return Livewire::test(ThemeSettingsScreen::class)
        ->set('themeZip', UploadedFile::fake()->createWithContent('bundler.zip', $bytes))
        ->set('installPassword', 'password')->call('installTheme')->assertHasNoErrors();
}

function bundlerStored(string $url): ?string
{
    return Storage::disk('public')->get(str_replace('/storage/', '', $url));
}

it('takes images, slider and banners to another site', function () {
    $logo = bundlerPicture('media/company/logo.png', 11);
    $spaced = bundlerPicture('media/my photo.png', 12);
    $slide = bundlerPicture('media/slide.png', 13);
    $promo = bundlerPicture('media/promo.png', 14);
    ThemeSettings::merge('bundler', [
        'theme_bundler_items' => [['image' => '/storage/media/company/logo.png', 'text' => 'লোগো']],
        'theme_bundler_photo' => rtrim(config('app.url'), '/').'/storage/media/my photo.png',
        'theme_bundler_html' => '<img src="/storage/media/company/logo.png"> x',
        'theme_bundler_remote' => 'https://cdn.example.org/storage/media/far.png',
    ]);
    Setting::set('home_hero_slides', json_encode([['image' => '/storage/media/slide.png', 'title' => 'Hi', 'title_bn' => 'হাই', 'link' => '/shop']]));
    Setting::set('home_promo_banner_1', '/storage/media/promo.png');
    Setting::set('home_promo_banner_2', '/default/promo-banner-2.svg');

    $bytes = bundlerMovesSite($leftOut);
    expect($leftOut)->toBe(['missing' => [], 'skipped' => []]);
    Setting::set('watermark_enabled', '1');
    installBundler($bytes);

    $values = ThemeSettings::all('bundler');
    $image = $values['theme_bundler_items'][0]['image'];
    $slides = HeroSlides::stored();

    expect(bundlerStored($image))->toBe($logo)
        ->and($values['theme_bundler_items'][0]['text'])->toBe('লোগো')
        ->and($values['theme_bundler_html'])->toBe('<img src="'.$image.'"> x')
        ->and(bundlerStored($values['theme_bundler_photo']))->toBe($spaced)
        ->and($values['theme_bundler_remote'])->toBe('https://cdn.example.org/storage/media/far.png')
        ->and($slides)->toHaveCount(1)
        ->and($slides[0])->toMatchArray(['title' => 'Hi', 'title_bn' => 'হাই', 'link' => '/shop'])
        ->and(bundlerStored($slides[0]['image']))->toBe($slide)
        ->and(Setting::get('home_hero_image'))->toBe($slides[0]['image'])
        ->and(bundlerStored(Setting::get('home_promo_banner_1')))->toBe($promo)
        ->and(MediaLibrary::count())->toBe(4)
        ->and(MediaLibrary::pluck('original_filename')->all())->toContain('logo.png', 'my photo.png')
        ->and(is_dir(Themes::path().'/bundler/'.ThemeBundle::DIR))->toBeFalse();
});

it('leaves the slider and banners a site already has alone', function () {
    bundlerPicture('media/slide.png', 13);
    Setting::set('home_hero_slides', json_encode([['image' => '/storage/media/slide.png']]));
    Setting::set('home_promo_banner_1', '/storage/media/slide.png');

    $bytes = bundlerMovesSite();
    $mine = json_encode([['image' => '/default/hero-bg.svg', 'title' => 'Mine']]);
    Setting::set('home_hero_slides', $mine);
    Setting::set('home_promo_banner_1', '/storage/media/mine.png');
    installBundler($bytes);

    expect(Setting::get('home_hero_slides'))->toBe($mine)
        ->and(Setting::get('home_promo_banner_1'))->toBe('/storage/media/mine.png');
});

it('uses the picture already there when installed back on the same site', function () {
    bundlerPicture('media/logo.png', 11);
    ThemeSettings::merge('bundler', ['theme_bundler_logo' => '/storage/media/logo.png']);
    $path = Themes::toZip('bundler');
    $bytes = file_get_contents($path);
    File::delete($path);
    Themes::delete('bundler');
    installBundler($bytes);

    expect(ThemeSettings::all('bundler')['theme_bundler_logo'])->toBe('/storage/media/logo.png')
        ->and(Storage::disk('public')->allFiles())->toBe(['media/logo.png']);
});

it('does not replace a different picture of the same name', function () {
    $ours = bundlerPicture('media/logo.png', 11);
    ThemeSettings::merge('bundler', ['theme_bundler_logo' => '/storage/media/logo.png']);
    $bytes = bundlerMovesSite();
    $theirs = bundlerPicture('media/logo.png', 99);
    installBundler($bytes);

    expect(Storage::disk('public')->get('media/logo.png'))->toBe($theirs)
        ->and(bundlerStored(ThemeSettings::all('bundler')['theme_bundler_logo']))->toBe($ours);
});

it('downloads the theme and says which pictures are not in it', function () {
    Storage::disk('public')->put('user-documents/nid.png', 'private');
    ThemeSettings::merge('bundler', [
        'theme_bundler_a' => '/storage/media/gone.png',
        'theme_bundler_b' => '/storage/user-documents/nid.png',
        'theme_bundler_c' => '/storage/media/../user-documents/nid.png',
    ]);

    Livewire::test(ThemeSettingsScreen::class)->call('downloadTheme', 'bundler')
        ->assertFileDownloaded('bundler.zip')->assertSee('3 image(s)')->assertSee('gone.png');

    $path = Themes::toZip('bundler');
    $zip = new ZipArchive;
    $zip->open($path);
    expect($zip->locateName('bundler/'.ThemeBundle::DIR.'/'.ThemeBundle::FILE))->toBeFalse();
    $zip->close();
    File::delete($path);
});

it('leaves out what would make the zip too big to install', function () {
    bundlerPicture('media/logo.png', 11);
    $json = json_encode(['global' => ['logo' => '/storage/media/logo.png']]);

    expect(ThemeBundle::collect('bundler', $json, 262144, 100)['skipped'])->toBe(['/storage/media/logo.png'])
        ->and(ThemeBundle::collect('bundler', $json, 1000000, 2)['skipped'])->toBe(['/storage/media/logo.png'])
        ->and(ThemeBundle::collect('bundler', $json, 1000000, 100)['files'])->toHaveCount(1);
});

it('refuses a script dressed as a picture and a path outside the bundle', function () {
    $dir = Themes::path().'/bundler/'.ThemeBundle::DIR;
    File::ensureDirectoryExists($dir.'/media');
    File::put($dir.'/media/0001.png', '<?php echo 1;');
    File::put($dir.'/'.ThemeBundle::FILE, json_encode([
        'files' => [
            'media/0001.png' => ['path' => 'media/x.php', 'name' => 'x.php', 'urls' => ['/storage/media/x.png']],
            '../theme.json' => ['path' => '../../.env', 'name' => 'e', 'urls' => ['/storage/media/y.png']],
            'media/0002.png' => 'junk',
        ],
        'hero_slides' => [['image' => '/storage/media/x.png', 'title' => 'Kept']],
        'promos' => 'junk',
    ]));

    $result = ThemeBundle::restore('bundler');

    expect($result['media'])->toBe(0)->and($result['failed'])->toBe(3)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and(HeroSlides::stored()[0])->toMatchArray(['image' => '', 'title' => 'Kept'])
        ->and(is_dir($dir))->toBeFalse();
});
