<?php

use App\Livewire\Admin\Orders\Show as AdminOrderShow;
use App\Livewire\Frontend\Checkout;
use App\Models\Order;
use App\Models\Page;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Cart;
use App\Support\PaymentMethods;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Setting::set('site_theme', 'classic_ecommerce');
    PaymentGateway::create(['code' => 'manual_bkash', 'name' => 'bKash (Send Money)', 'is_enabled' => true,
        'credentials' => ['account_number' => '01711111111', 'account_type' => 'Personal', 'instructions' => 'Send money']]);
});

function manualPaymentProduct(string $type = 'physical'): Product
{
    $product = Product::factory()->published()->create(['quantity' => 5, 'price' => 100, 'product_type' => $type]);
    // A real product always has its paired Page (where its slug lives).
    Page::create(['type' => 'product', 'product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'title' => $product->name, 'slug' => 'p-'.$product->id, 'status' => 'active']);
    Cart::add($product->id, 1);

    return $product;
}

function fillCheckout($component, string $method = 'manual_bkash')
{
    return $component
        ->set('customer_name', 'Buyer')->set('customer_email', 'buyer@example.com')
        ->set('customer_phone', '01800000000')->set('shipping_address', 'Dhaka')
        ->set('payment_method', $method);
}

it('shows the shop number and asks for the TrxID when a manual method is picked', function () {
    manualPaymentProduct();

    fillCheckout(Livewire::test(Checkout::class))
        ->assertSee('01711111111')->assertSee('Transaction ID');
});

it('requires a TrxID and sender number for a manual method', function () {
    manualPaymentProduct();

    fillCheckout(Livewire::test(Checkout::class))->call('placeOrder')
        ->assertHasErrors(['payer_number', 'trx_id']);
});

it('places a pending order keeping the TrxID, for a physical and a digital product alike', function (string $type) {
    manualPaymentProduct($type);

    fillCheckout(Livewire::test(Checkout::class))
        ->set('payer_number', '01900000000')->set('trx_id', '8n7a6d5ee7m')
        ->call('placeOrder')->assertHasNoErrors();

    $order = Order::latest('id')->first();
    $transaction = $order->transactions()->first();

    expect($order->payment_status)->toBe('pending')
        ->and($transaction->payment_method)->toBe('manual_bkash')
        ->and($transaction->meta)->toBe(['trx_id' => '8N7A6D5EE7M', 'payer_number' => '01900000000']);
})->with(['physical', 'digital']);

it('rejects a TrxID already used on another order', function () {
    $order = Order::factory()->create(['payment_method' => 'manual_bkash']);
    Transaction::create(['order_id' => $order->id, 'payment_method' => 'manual_bkash', 'amount' => 1, 'meta' => ['trx_id' => 'ABC123XYZ', 'payer_number' => '017']]);

    manualPaymentProduct();

    fillCheckout(Livewire::test(Checkout::class))
        ->set('payer_number', '01900000000')->set('trx_id', 'abc123xyz')
        ->call('placeOrder')->assertHasErrors(['trx_id']);
});

it('keeps manual methods on a digital cart while Cash on Delivery is withdrawn', function () {
    expect(PaymentMethods::availableFor(true))->toHaveKey('manual_bkash')->not->toHaveKey('cod');
});

it('lets an admin approve or reject the payment on the order', function () {
    Role::findOrCreate('admin', 'web');
    $this->actingAs(User::factory()->admin()->create());

    $order = Order::factory()->create(['payment_method' => 'manual_bkash', 'payment_status' => 'pending', 'status' => 'pending']);
    $transaction = Transaction::create(['order_id' => $order->id, 'payment_method' => 'manual_bkash', 'amount' => 100, 'meta' => ['trx_id' => 'TRX111222', 'payer_number' => '017']]);

    Livewire::test(AdminOrderShow::class, ['id' => $order->id])
        ->assertSee('TRX111222')->assertSee('Approve')
        ->call('approveTransaction', $transaction->id);

    expect($order->fresh()->payment_status)->toBe('paid')
        ->and($transaction->fresh()->status)->toBe('success');

    $order2 = Order::factory()->create(['payment_method' => 'manual_bkash', 'payment_status' => 'pending']);
    $t2 = Transaction::create(['order_id' => $order2->id, 'payment_method' => 'manual_bkash', 'amount' => 100, 'meta' => ['trx_id' => 'TRX333444', 'payer_number' => '017']]);

    Livewire::test(AdminOrderShow::class, ['id' => $order2->id])->call('rejectTransaction', $t2->id);

    expect($order2->fresh()->payment_status)->toBe('failed')
        ->and($t2->fresh()->status)->toBe('failed');
});
