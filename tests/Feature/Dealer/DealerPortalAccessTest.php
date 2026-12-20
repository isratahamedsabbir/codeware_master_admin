<?php

use App\Models\ProductDealer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    activateRoles('dealer');
});

test('guests are redirected to login from the dealer portal', function () {
    $this->get(route('dealer.dashboard'))->assertRedirect('/login');
});

test('a user with no dealers assigned is forbidden from the dealer portal', function () {
    $user = User::factory()->create();
    $user->assignRole('dealer');

    $this->actingAs($user)->get(route('dealer.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('dealer.products'))->assertForbidden();
    $this->actingAs($user)->get(route('dealer.orders'))->assertForbidden();
});

test('a user assigned to a dealer but without the dealer role is forbidden from the dealer portal', function () {
    $user = User::factory()->create();
    $dealer = ProductDealer::factory()->create();
    $dealer->users()->attach($user);

    $this->actingAs($user)->get(route('dealer.dashboard'))->assertForbidden();
});

test('a user with the dealer role and an assigned dealer can access the dealer portal', function () {
    $user = User::factory()->create();
    $user->assignRole('dealer');
    $dealer = ProductDealer::factory()->create();
    $dealer->users()->attach($user);

    $this->actingAs($user)->get(route('dealer.dashboard'))->assertOk();
    $this->actingAs($user)->get(route('dealer.products'))->assertOk();
    $this->actingAs($user)->get(route('dealer.orders'))->assertOk();
});

test('an admin user is not automatically granted dealer portal access', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('dealer.dashboard'))->assertForbidden();
});

test('the dashboard route always sends to the admin panel, never bounces to the dealer host', function () {
    // The dealer portal has its own separate login/session on its own host
    // (host-only cookies — see .env's SESSION_DOMAIN), so a session here can
    // never carry over there. The admin panel likewise lives on its own host,
    // so /dashboard redirects straight to admin.codeware.test — a dealer-only
    // account lands there and gets the normal 403 from AdminMiddleware, which
    // is a clearer outcome than bouncing to the dealer login as a guest.
    $admin = User::factory()->admin()->create();
    $regular = User::factory()->create();
    $dealerOnly = User::factory()->create();
    $dealerOnly->assignRole('dealer');
    ProductDealer::factory()->create()->users()->attach($dealerOnly);

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(config('app.admin_url'));
    $this->actingAs($regular)->get(route('dashboard'))->assertRedirect(config('app.admin_url'));

    $this->actingAs($dealerOnly)->get(route('dashboard'))->assertRedirect(config('app.admin_url'));
    $this->actingAs($dealerOnly)->get(config('app.admin_url'))->assertForbidden();
});
