<?php

use App\Livewire\Admin\Domains\Index;
use App\Models\User;
use App\Support\Domains;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
});

it('saves a domain and lays it over the config', function () {
    Livewire::test(Index::class)
        ->set('urls.dealer', 'https://partner.example.test')
        ->call('save')
        ->assertHasNoErrors();

    Domains::apply();

    expect(config('app.dealer_host'))->toBe('partner.example.test')
        ->and(config('app.dealer_url'))->toBe('https://partner.example.test');
});

it('refuses two panels on one domain', function () {
    Livewire::test(Index::class)
        ->set('urls.dealer', 'https://panel.example.test')
        ->set('urls.delivery', 'https://panel.example.test')
        ->call('save')
        ->assertHasErrors(['urls.delivery']);

    expect(DB::table('domains')->where('key', 'dealer')->value('url'))->toBeNull();
});

it('is closed to staff', function () {
    $this->actingAs(User::factory()->staff()->create());

    $this->get(route('admin.domains'))->assertForbidden();
});

it('clears the saved domains from the command line', function () {
    Domains::save(['admin' => 'https://wrong.example.test']);

    $this->artisan('domains:reset')->assertSuccessful();

    expect(DB::table('domains')->where('key', 'admin')->value('url'))->toBeNull();
});
