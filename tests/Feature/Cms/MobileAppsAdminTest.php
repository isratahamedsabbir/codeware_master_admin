<?php

use App\Livewire\Admin\MobileApps\Index;
use App\Models\MobileApp;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

it('opens with both stores hidden until a link is saved', function () {
    $this->get(route('admin.mobile-apps'))->assertOk()
        ->assertSee('Google Play')->assertSee('App Store')->assertSee('Library &amp; Settings', false)
        ->assertSee('Hidden')->assertDontSee('Click the badge');
});

it('saves only the store whose button was pressed', function () {
    Livewire::test(Index::class)
        ->set('urls.google_play', ' play.google.com/store/apps/details?id=com.shop ')
        ->set('urls.app_store', 'not finished')
        ->call('save', 'google_play')
        ->assertHasNoErrors()
        ->assertSet('urls.app_store', 'not finished')
        ->assertSee('Visible');

    expect(MobileApp::url('google_play'))->toBe('https://play.google.com/store/apps/details?id=com.shop')
        ->and(MobileApp::url('app_store'))->toBeNull();
});

it('hides a badge when its link is cleared', function () {
    MobileApp::create(['platform' => 'app_store', 'url' => 'https://apps.apple.com/app/id1']);

    Livewire::test(Index::class)->set('urls.app_store', '')->call('save', 'app_store')->assertHasNoErrors();

    expect(MobileApp::url('app_store'))->toBeNull();
});

it('refuses a link that is not to that store', function (string $platform, string $url) {
    Livewire::test(Index::class)->set("urls.{$platform}", $url)->call('save', $platform)
        ->assertHasErrors("urls.{$platform}");

    expect(MobileApp::count())->toBe(0);
})->with([
    'the other store' => ['google_play', 'https://apps.apple.com/app/id1'],
    'a look-alike host' => ['app_store', 'https://apps.apple.com.example.org/app'],
    'script' => ['google_play', 'javascript:alert(1)'],
    'not a link' => ['app_store', 'my app'],
]);

it('ignores an unknown store', function () {
    Livewire::test(Index::class)->call('save', 'other')->assertHasNoErrors();

    expect(MobileApp::count())->toBe(0);
});
