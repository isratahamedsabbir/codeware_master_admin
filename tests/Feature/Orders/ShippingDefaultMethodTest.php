<?php

use App\Livewire\Admin\ShippingMethods\Index as ShippingMethodsIndex;
use App\Models\ShippingMethod;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->actingAs(User::factory()->admin()->create());

    $this->first = ShippingMethod::create(['name' => 'Pickup', 'cost' => 0, 'status' => 'active']);
    $this->second = ShippingMethod::create(['name' => 'Inside Dhaka', 'cost' => 60, 'status' => 'active']);
});

it('keeps only one shipping method as the default', function () {
    Livewire::test(ShippingMethodsIndex::class)
        ->call('toggleDefault', $this->first->id)
        ->call('toggleDefault', $this->second->id);

    expect($this->first->refresh()->is_default)->toBeFalse()
        ->and($this->second->refresh()->is_default)->toBeTrue();
});

it('removes the default when clicked again or deactivated', function () {
    $component = Livewire::test(ShippingMethodsIndex::class)
        ->call('toggleDefault', $this->second->id)
        ->call('toggleDefault', $this->second->id);

    expect($this->second->refresh()->is_default)->toBeFalse();

    $component->call('toggleDefault', $this->second->id)
        ->call('toggleStatus', $this->second->id);

    expect($this->second->refresh()->is_default)->toBeFalse();
});

it('activates an inactive method when it is made the default', function () {
    $this->second->update(['status' => 'inactive']);

    Livewire::test(ShippingMethodsIndex::class)->call('toggleDefault', $this->second->id);

    expect($this->second->refresh()->status)->toBe('active');
});
