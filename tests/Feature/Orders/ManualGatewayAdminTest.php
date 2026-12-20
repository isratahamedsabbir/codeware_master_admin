<?php

use App\Livewire\Admin\PaymentGateways\Index;
use App\Models\PaymentGateway;
use App\Models\User;
use Database\Seeders\PaymentGatewaySeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('lets an admin set the receiving number of a manual payment method', function () {
    Role::findOrCreate('admin', 'web');
    $this->actingAs(User::factory()->admin()->create());
    $this->seed(PaymentGatewaySeeder::class);

    Livewire::test(Index::class)
        ->assertSee('bKash (Send Money)')->assertSee('Your receiving number')
        ->set('gateways.manual_bkash.credentials.account_number', '01712345678')
        ->call('save', 'manual_bkash');

    expect(PaymentGateway::where('code', 'manual_bkash')->first()->credential('account_number'))->toBe('01712345678');

    // Re-seeding must not wipe the number the admin typed in.
    $this->seed(PaymentGatewaySeeder::class);
    expect(PaymentGateway::where('code', 'manual_bkash')->first()->credential('account_number'))->toBe('01712345678');
});
