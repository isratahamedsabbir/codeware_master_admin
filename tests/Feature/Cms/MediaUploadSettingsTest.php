<?php

use App\Livewire\Admin\MediaLibrary\Index;
use App\Livewire\Admin\MediaLibrary\PickerModal;
use App\Livewire\Admin\Posts\Form;
use App\Models\MediaLibrary;
use App\Models\Setting;
use App\Models\User;
use App\Support\MediaRules;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Media Library → Upload Settings: which extensions each kind of file may have and
 * how big it can be, enforced by every upload path through App\Support\MediaRules.
 */

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

it('ships defaults that match what the site accepted before', function () {
    expect(MediaRules::extensions('image'))->toBe(['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'])
        ->and(MediaRules::extensions('video'))->toBe(['mp4'])
        ->and(MediaRules::maxMb('video'))->toBe(500)
        ->and(MediaRules::allows('php'))->toBeFalse()
        ->and(MediaRules::allows('svg'))->toBeFalse();
});

it('saves the settings from the Media Library page', function () {
    Livewire::test(Index::class)
        ->call('openUploadSettingsModal')
        ->set('uploadExtensions.image', ['jpg', 'png'])
        ->set('uploadExtensions.video', ['mp4', 'webm'])
        ->set('uploadMaxMb.image', 3)
        ->set('uploadMaxMb.document', 20)
        ->call('saveUploadSettings')
        ->assertHasNoErrors();

    expect(MediaRules::extensions('image'))->toBe(['jpg', 'png'])
        ->and(MediaRules::extensions('video'))->toBe(['mp4', 'webm'])
        ->and(MediaRules::maxMb('image'))->toBe(3)
        ->and(MediaRules::maxMb('document'))->toBe(20);
});

it('only accepts extensions from the safe catalogue and sane limits', function () {
    Livewire::test(Index::class)
        ->call('openUploadSettingsModal')
        ->set('uploadExtensions.document', ['pdf', 'php'])
        ->set('uploadExtensions.image', ['svg'])
        ->set('uploadMaxMb.video', 9999)
        ->set('uploadMaxMb.audio', 0)
        ->call('saveUploadSettings')
        ->assertHasErrors(['uploadExtensions.document.1', 'uploadExtensions.image.0', 'uploadMaxMb.video', 'uploadMaxMb.audio']);

    expect(MediaRules::allows('php'))->toBeFalse();
});

it('turns a type off in the picker and enforces the size limit', function () {
    Setting::set('media_image_extensions', 'jpg,png');
    Setting::set('media_image_max_mb', '1');

    $upload = fn (string $name, int $kb) => UploadedFile::fake()->image($name)->size($kb);

    Livewire::test(PickerModal::class)
        ->set('uploadFiles', [$upload('photo.gif', 50)])
        ->call('saveUploads')
        ->assertHasErrors('uploadFiles.0');

    Livewire::test(PickerModal::class)
        ->set('uploadFiles', [$upload('big.png', 2000)])
        ->call('saveUploads')
        ->assertHasErrors('uploadFiles.0');

    Livewire::test(PickerModal::class)
        ->set('uploadFiles', [$upload('ok.png', 100)])
        ->call('saveUploads')
        ->assertHasNoErrors();

    expect(MediaLibrary::count())->toBe(1);
});

it('lets a newly enabled type through and uses that type\'s own limit', function () {
    Setting::set('media_video_extensions', 'mp4,webm');
    Setting::set('media_video_max_mb', '5');

    Livewire::test(PickerModal::class)
        ->set('uploadFiles', [UploadedFile::fake()->create('clip.webm', 4000, 'video/webm')])
        ->call('saveUploads')
        ->assertHasNoErrors();

    Livewire::test(PickerModal::class)
        ->set('uploadFiles', [UploadedFile::fake()->create('long.webm', 6000, 'video/webm')])
        ->call('saveUploads')
        ->assertHasErrors('uploadFiles.0');
});

it('applies to the chunked endpoint too', function () {
    Setting::set('media_video_extensions', '');

    $this->postJson(route('admin.media-library.chunk-upload'), [
        'chunk' => UploadedFile::fake()->createWithContent('chunk', 'x'),
        'chunkIndex' => 0,
        'totalChunks' => 1,
        'uploadId' => 'abc-123',
        'filename' => 'movie.mp4',
    ])->assertStatus(422);
});

it('applies to upload by URL', function () {
    Setting::set('media_image_extensions', 'jpg');

    Http::fake(['*' => Http::response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='), 200)]);

    Livewire::test(PickerModal::class)
        ->set('importUrl', 'https://93.184.216.34/a.png')
        ->call('importFromUrl')
        ->assertHasErrors('importUrl');
});

it('applies to the admin API and the post video field', function () {
    Setting::set('media_image_extensions', 'jpg');

    $this->actingAs(User::factory()->admin()->create(), 'sanctum')
        ->postJson('/api/v1/admin/media', ['file' => UploadedFile::fake()->image('a.png')])
        ->assertStatus(422);

    Setting::set('media_video_extensions', 'webm');

    Livewire::test(Form::class)
        ->set('title.en', 'Clip')
        ->set('videoUpload', UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'))
        ->call('save')
        ->assertHasErrors('videoUpload');
});

it('accepts zip archives by default and can switch them off', function () {
    expect(MediaRules::extensions('archive'))->toBe(['zip', 'rar', '7z'])
        ->and(MediaRules::allows('zip'))->toBeTrue()
        ->and(MediaRules::accept(['archive']))->toBe('.zip,.rar,.7z');

    $zip = fn () => UploadedFile::fake()->createWithContent('site.zip', "PK\x03\x04".str_repeat("\0", 60));

    Livewire::test(PickerModal::class)
        ->set('uploadFiles', [$zip()])
        ->call('saveUploads')
        ->assertHasNoErrors();

    expect(MediaLibrary::where('original_filename', 'site.zip')->exists())->toBeTrue();

    Setting::set('media_archive_extensions', '');

    Livewire::test(PickerModal::class)
        ->set('uploadFiles', [$zip()])
        ->call('saveUploads')
        ->assertHasErrors('uploadFiles.0');
});

it('imports a zip from a URL when archives are on', function () {
    Http::fake(['*' => Http::response("PK\x05\x06".str_repeat("\0", 18), 200)]);

    Livewire::test(PickerModal::class)
        ->set('importUrl', 'https://93.184.216.34/files/a.zip')
        ->call('importFromUrl')
        ->assertHasNoErrors();

    expect(MediaLibrary::where('original_filename', 'a.zip')->exists())->toBeTrue();
});
