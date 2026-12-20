<?php

use App\Livewire\Admin\PaymentGateways\Index as PaymentGatewaysIndex;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Support\PaymentMethods;
use Database\Seeders\PaymentGatewaySeeder;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('seeder creates the default payment gateway rows, disabled by default', function () {
    $this->artisan('db:seed', ['--class' => PaymentGatewaySeeder::class]);

    foreach (['paypal', 'stripe', 'bkash', 'sslcommerz', 'applepay', 'googlepay'] as $code) {
        $gateway = PaymentGateway::where('code', $code)->first();

        expect($gateway)->not->toBeNull()
            ->and($gateway->is_enabled)->toBeFalse();
    }
});

it('renders the payment gateways screen', function () {
    $this->artisan('db:seed', ['--class' => PaymentGatewaySeeder::class]);

    Livewire::test(PaymentGatewaysIndex::class)
        ->assertStatus(200)
        ->assertSee('PayPal')
        ->assertSee('Stripe')
        ->assertSee('bKash')
        ->assertSee('SSLCommerz')
        ->assertSee('Apple Pay')
        ->assertSee('Google Pay');
});

it('is reachable at its own admin route', function () {
    $this->artisan('db:seed', ['--class' => PaymentGatewaySeeder::class]);

    $this->get(route('admin.payment-gateways'))->assertOk();
});

it('saves gateway credentials and enabled state through the form', function () {
    $this->artisan('db:seed', ['--class' => PaymentGatewaySeeder::class]);

    Livewire::test(PaymentGatewaysIndex::class)
        ->set('gateways.stripe.is_enabled', true)
        ->set('gateways.stripe.mode', 'live')
        ->set('gateways.stripe.credentials.live.publishable_key', 'pk_live_123')
        ->set('gateways.stripe.credentials.live.secret_key', 'sk_live_123')
        ->call('save', 'stripe')
        ->assertHasNoErrors();

    $stripe = PaymentGateway::where('code', 'stripe')->firstOrFail();

    expect($stripe->is_enabled)->toBeTrue()
        ->and($stripe->mode)->toBe('live')
        ->and($stripe->credential('publishable_key'))->toBe('pk_live_123')
        ->and($stripe->credential('secret_key'))->toBe('sk_live_123');
});

it('only lists enabled gateways as available payment methods, alongside cash on delivery', function () {
    $this->artisan('db:seed', ['--class' => PaymentGatewaySeeder::class]);

    // The seeder ships the bKash / Nagad send-money gateways switched on.
    expect(PaymentMethods::available())->not->toHaveKey('stripe')->toHaveKey('cod');

    PaymentGateway::where('code', 'stripe')->update(['is_enabled' => true]);

    expect(PaymentMethods::available())->toHaveKey('stripe', 'Stripe')
        ->and(PaymentMethods::isAvailable('stripe'))->toBeTrue()
        ->and(PaymentMethods::isAvailable('paypal'))->toBeFalse();
});

it('blocks staff from the payment gateways screen', function () {
    $this->seed(RolePermissionSeeder::class);
    $staff = User::factory()->create();
    $staff->assignRole('staff');

    $this->actingAs($staff)->get(route('admin.payment-gateways'))->assertForbidden();
});

it('keeps test and live credentials side by side and reads the set of the selected mode', function () {
    $this->artisan('db:seed', ['--class' => PaymentGatewaySeeder::class]);

    Livewire::test(PaymentGatewaysIndex::class)
        ->set('gateways.stripe.credentials.test.secret_key', 'sk_test_1')
        ->set('gateways.stripe.mode', 'live')
        ->set('gateways.stripe.credentials.live.secret_key', 'sk_live_1')
        ->call('save', 'stripe');

    $stripe = PaymentGateway::where('code', 'stripe')->firstOrFail();

    expect($stripe->credential('secret_key'))->toBe('sk_live_1');

    $stripe->mode = 'test';

    expect($stripe->credential('secret_key'))->toBe('sk_test_1');
});

it('treats credentials saved before the split as belonging to the current mode', function () {
    $gateway = new PaymentGateway(['mode' => 'sandbox', 'credentials' => ['store_id' => 'old']]);

    expect($gateway->credentialsForForm())->toBe(['sandbox' => ['store_id' => 'old']])
        ->and($gateway->credential('store_id'))->toBe('old');
});
