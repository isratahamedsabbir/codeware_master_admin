<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

it('offers the customize menu on a screen with parts to hide', function () {
    $this->get(route('admin.dashboard'))->assertOk()
        ->assertSee('admin-screen-options-panel', false)
        ->assertSee('Workspace overview');
});

it('leaves the customize button off a screen with nothing to hide', function () {
    $this->get(route('admin.theme-settings'))->assertOk()->assertDontSee('admin-screen-options-panel', false);
});

it('marks a local picture with its modified time and leaves other addresses alone', function () {
    expect(versioned_asset('/default/logo.png'))->toBe('/default/logo.png?v='.filemtime(public_path('default/logo.png')))
        ->and(versioned_asset('/default/missing.png'))->toBe('/default/missing.png')
        ->and(versioned_asset('https://cdn.example.com/logo.png'))->toBe('https://cdn.example.com/logo.png');
});
