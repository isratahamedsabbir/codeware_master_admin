<?php

use App\Models\User;
use App\Support\Installer;

beforeEach(function () {
    Installer::$enabledInTests = true;
    Installer::$lockOverride = sys_get_temp_dir().'/installer-test-'.uniqid();
});

afterEach(function () {
    @unlink(Installer::$lockOverride);
    @unlink(Installer::$lockOverride.'-code');
    Installer::$enabledInTests = false;
    Installer::$lockOverride = null;
});

it('asks for the admin domain once the database is migrated but has no users', function () {
    $this->get('/anything')->assertOk()->assertSee('Admin panel setup');
});

it('refuses a submission from another origin', function () {
    $this->post('/', [], ['Origin' => 'https://evil.example'])->assertForbidden();
});

it('will not use the website domain as the admin domain', function () {
    config(['app.url' => 'http://site.test']);

    $this->post('http://site.test/', ['domain' => 'site.test', 'setup_code' => Installer::setupCode()])
        ->assertStatus(422)->assertSee('must differ');

    expect(User::count())->toBe(0);
});

it('does nothing without the setup code kept on the server', function () {
    $this->post('/', ['domain' => 'admin.site.test', 'admin_password' => 'long-enough-1', 'admin_password_confirmation' => 'long-enough-1'])
        ->assertStatus(422)->assertSee('setup code is not right');

    expect(User::count())->toBe(0);
});

it('asks for an admin password of its own instead of a known one', function () {
    $this->post('/', ['domain' => 'admin.site.test', 'setup_code' => Installer::setupCode(), 'admin_password' => '12345678', 'admin_password_confirmation' => '12345678'])
        ->assertStatus(422)->assertSee('at least 12 characters')->assertDontSee('12345678');

    expect(User::count())->toBe(0);
});

it('stays closed on a site that already has users, even if they are later removed', function () {
    User::factory()->create();
    expect(Installer::installed())->toBeTrue();

    User::query()->delete();
    expect(Installer::installed())->toBeTrue();
});
