<?php

use App\Models\User;
use App\Support\Installer;

beforeEach(function () {
    Installer::$enabledInTests = true;
    Installer::$lockOverride = sys_get_temp_dir().'/installer-test-'.uniqid();
});

afterEach(function () {
    @unlink(Installer::$lockOverride);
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
    $this->post('http://site.test/', [
        'domain' => 'site.test',
        'name' => 'Owner',
        'email' => 'owner@example.com',
        'password' => 'secret-pass-1',
        'password_confirmation' => 'secret-pass-1',
    ])->assertStatus(422)->assertSee('must differ');

    expect(User::count())->toBe(0);
});

it('stays closed on a site that already has users, even if they are later removed', function () {
    User::factory()->create();
    expect(Installer::installed())->toBeTrue();

    User::query()->delete();
    expect(Installer::installed())->toBeTrue();
});
