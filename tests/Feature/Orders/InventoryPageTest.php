<?php

use App\Livewire\Admin\Inventory\Index;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('filters stock by level and shows stats', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));

    Product::factory()->published()->create(['quantity' => 0]);
    Product::factory()->published()->create(['quantity' => 50]);

    Livewire::actingAs($admin)->test(Index::class)
        ->assertOk()
        ->assertSee('Out of stock')
        ->call('setLevel', 'out')
        ->assertSet('level', 'out')
        ->set('tab', 'history')
        ->set('moveType', 'sale')
        ->assertOk();
});
