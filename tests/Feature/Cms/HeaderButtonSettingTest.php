<?php

use App\Livewire\Admin\Settings\Index;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin');
    $this->actingAs(tap(User::factory()->create())->assignRole('admin'));
});

it('shows icon only by default and adds the text when switched on', function () {
    $this->get(route('admin.settings'))->assertSee('data-header-buttons="icon"', false);

    Livewire::test(Index::class)
        ->assertSet('settings.header_button_text', false)
        ->set('settings.header_button_text', true);

    $this->get(route('admin.settings'))->assertSee('data-header-buttons="both"', false);
});

it('keeps panel options on their own tab, apart from the widgets', function () {
    $html = $this->get(route('admin.settings'))->assertOk()->getContent();

    expect($html)->toMatch('/x-show="tab === \'options\'"/')
        ->toMatch('/x-show="tab === \'widgets\'"/')
        ->toContain('CMS, table actions, header buttons');
});
