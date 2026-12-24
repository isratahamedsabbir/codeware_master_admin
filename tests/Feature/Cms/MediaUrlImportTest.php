<?php

use App\Livewire\Admin\MediaLibrary\PickerModal;
use App\Models\MediaLibrary;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Media Library → Upload by URL. The server fetches the file, so the address is
 * untrusted: private networks, odd schemes/ports and wrong file types are refused.
 */

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

function tinyPng(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
}

it('imports an image from a public address into the library', function () {
    Http::fake(['*' => Http::response(tinyPng(), 200, ['Content-Type' => 'image/png'])]);

    Livewire::test(PickerModal::class)
        ->set('importUrl', 'https://93.184.216.34/photos/Team%20Photo.png')
        ->call('importFromUrl')
        ->assertHasNoErrors();

    $media = MediaLibrary::firstOrFail();
    expect($media->file_type)->toBe('image')
        ->and($media->mime_type)->toBe('image/png')
        ->and($media->original_filename)->toEndWith('.png');
    Storage::disk('public')->assertExists($media->path);
});

it('judges the file by its bytes, not its address or Content-Type', function () {
    Http::fake(['*' => Http::response('<?php echo 1;', 200, ['Content-Type' => 'image/png'])]);

    Livewire::test(PickerModal::class)
        ->set('importUrl', 'https://93.184.216.34/shell.png')
        ->call('importFromUrl')
        ->assertHasErrors('importUrl');

    expect(MediaLibrary::count())->toBe(0);
});

it('refuses addresses that point at private or local networks', function (string $url) {
    Http::fake();

    Livewire::test(PickerModal::class)
        ->set('importUrl', $url)
        ->call('importFromUrl')
        ->assertHasErrors('importUrl');

    Http::assertNothingSent();
})->with([
    'loopback' => 'http://127.0.0.1/a.png',
    'localhost name' => 'http://localhost/a.png',
    'private range' => 'http://192.168.1.10/a.png',
    'cloud metadata' => 'http://169.254.169.254/latest/meta-data/',
    'ipv6 loopback' => 'http://[::1]/a.png',
    'odd port' => 'http://93.184.216.34:8080/a.png',
    'credentials' => 'http://user:pass@93.184.216.34/a.png',
]);

it('rejects other schemes and an unsupported file type', function () {
    Livewire::test(PickerModal::class)
        ->set('importUrl', 'ftp://93.184.216.34/a.png')
        ->call('importFromUrl')
        ->assertHasErrors('importUrl');

    Http::fake(['*' => Http::response('hello world', 200, ['Content-Type' => 'text/plain'])]);

    Livewire::test(PickerModal::class)
        ->set('importUrl', 'https://93.184.216.34/notes.txt')
        ->call('importFromUrl')
        ->assertHasErrors('importUrl');
});

it('re-checks every redirect hop', function () {
    Http::fake(['*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/internal.png'])]);

    Livewire::test(PickerModal::class)
        ->set('importUrl', 'https://93.184.216.34/redirect.png')
        ->call('importFromUrl')
        ->assertHasErrors('importUrl');

    expect(MediaLibrary::count())->toBe(0);
});
