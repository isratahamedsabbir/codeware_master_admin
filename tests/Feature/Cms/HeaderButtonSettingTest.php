<?php

use App\Livewire\Admin\Settings\Index;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin');
    $this->actingAs(tap(User::factory()->create())->assignRole('admin'));
});

it('shows icon only by default and never lets both switches off', function () {
    Livewire::test(Index::class)
        ->assertSet('settings.header_button_icon', true)
        ->assertSet('settings.header_button_text', false)
        ->set('settings.header_button_icon', false)
        ->assertSet('settings.header_button_icon', true);

    expect(Setting::get('header_button_icon', true))->toBeTruthy();
});

it('can switch to text only', function () {
    Livewire::test(Index::class)
        ->set('settings.header_button_text', true)
        ->set('settings.header_button_icon', false)
        ->assertSet('settings.header_button_icon', false);

    $this->get(route('admin.settings'))->assertSee('data-header-buttons="text"', false);
});
