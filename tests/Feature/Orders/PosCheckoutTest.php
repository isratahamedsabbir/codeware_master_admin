<?php

use App\Livewire\Admin\Orders\Pos;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->actingAs(User::factory()->admin()->create());
    $this->item = Product::factory()->published()->create(['name' => ['en' => 'Till Item', 'bn' => ''], 'price' => 100, 'discount_price' => null, 'quantity' => 10]);
});

function posVat(): void
{
    Setting::set('vat_enabled', '1');
    Setting::set('vat_rate', '10');
}

it('shows the total with VAT and coupon that the order is then written with', function () {
    posVat();
    Coupon::factory()->create(['code' => 'TEN', 'type' => 'fixed', 'value' => 10, 'min_order_amount' => null, 'expires_at' => null, 'max_uses' => null, 'max_uses_per_user' => 1, 'status' => 'active']);

    $sell = fn () => Livewire::test(Pos::class)
        ->call('addProduct', $this->item->id)->call('addProduct', $this->item->id)
        ->set('coupon', 'ten')->set('discount', '40')->set('extraCharge', '5')
        ->assertViewHas('totals', fn ($t) => $t['coupon'] === 10.0 && $t['discount'] === 50.0 && $t['vat'] === 15.0 && $t['total'] === 170.0)
        ->set('received', '200')
        ->call('placeOrder')->assertHasNoErrors()->assertSet('lastChange', 30.0);

    $sell();
    $order = Order::latest('id')->first();

    expect((float) $order->total)->toBe(170.0)
        ->and((float) $order->vat_amount)->toBe(15.0)
        ->and((float) $order->discount)->toBe(50.0)
        ->and((float) $order->transactions()->sum('amount'))->toBe(170.0);

    // "Once per customer" does not make one customer of every walk-in.
    $sell();
    expect(Order::count())->toBe(2);
});

it('says why a coupon does not apply and does not sell without it', function () {
    Livewire::test(Pos::class)->call('addProduct', $this->item->id)->set('coupon', 'NOPE')
        ->assertSee('invalid or no longer available')
        ->call('placeOrder')->assertHasErrors('cart');

    expect(Order::count())->toBe(0);
});

it('does not complete a cash sale that is short', function () {
    Livewire::test(Pos::class)->call('addProduct', $this->item->id)->set('received', '60')
        ->call('placeOrder')->assertHasErrors('cart')->assertSee('40.00 short')
        ->set('received', '100')->call('placeOrder')->assertHasNoErrors();

    expect(Order::count())->toBe(1);
});

it('asks who owes the money on an unpaid sale', function () {
    Livewire::test(Pos::class)->call('addProduct', $this->item->id)->set('markPaid', false)
        ->call('placeOrder')->assertHasErrors('cart')
        ->set('customerName', 'Karim')->set('customerPhone', '01711111111')
        ->call('placeOrder')->assertHasNoErrors()->assertSet('markPaid', true);

    expect(Order::first()->payment_status)->toBe('pending');
});

it('leaves no order behind when the stock turns out short', function () {
    $till = Livewire::test(Pos::class)->call('addProduct', $this->item->id);

    // Another till sells the last ones while this sale is being written.
    Order::created(fn () => Product::whereKey($this->item->id)->update(['quantity' => 0]));
    $till->call('placeOrder')->assertHasErrors('cart');
    Order::flushEventListeners();

    expect(Order::count())->toBe(0)->and($this->item->fresh()->quantity)->toBe(10);
});

it('takes a typed quantity, held to what is in stock', function () {
    $till = Livewire::test(Pos::class)->call('addProduct', $this->item->id);
    $key = $till->get('cart.0.key');

    $till->call('setQuantity', $key, '7')->assertReturned(7)->assertSet('cart.0.quantity', 7)
        ->call('setQuantity', $key, '99')->assertReturned(10)
        ->call('setQuantity', $key, '')->assertReturned(10)
        ->call('setQuantity', $key, '-3')->assertReturned(10);
});

it('keeps the sale through a refresh, without products that left the shop', function () {
    $other = Product::factory()->published()->create(['quantity' => 5]);

    Livewire::test(Pos::class)->call('addProduct', $this->item->id)->call('addProduct', $other->id)->set('customerName', 'Rina');
    $other->delete();

    Livewire::test(Pos::class)->assertSet('customerName', 'Rina')->assertCount('cart', 1)
        ->assertSet('cart.0.product_id', $this->item->id)
        ->call('placeOrder')->assertHasNoErrors();

    Livewire::test(Pos::class)->assertSet('cart', [])->assertSet('customerName', '');
});

it('says when a scanned code is unknown', function () {
    Livewire::test(Pos::class)->set('search', '000111')->call('addFirst')
        ->assertDispatched('notify', type: 'error')->assertSet('search', '');
});

it('refunds the VAT with the goods, to the last cent, and only once', function () {
    posVat();
    $this->item->update(['price' => 33.33]);

    Livewire::test(Pos::class)->call('addProduct', $this->item->id)->call('setQuantity', $this->item->id.':'.md5('[]'), 3)
        ->set('discount', '10')->call('placeOrder')->assertHasNoErrors();

    $order = Order::first();
    $line = $order->items()->first();

    $open = fn () => Livewire::test(Pos::class)->set('showRecent', true)->assertSee($order->order_number)
        ->call('returnSale', $order->order_number)->assertSet('returnOrderId', $order->id);

    $late = $open()->set('returnQty', [$line->id => 2]);
    $open()->set('returnQty', [$line->id => 1])->call('submitReturn')->assertHasNoErrors();
    $late->call('submitReturn')->assertHasNoErrors();

    expect($order->fresh()->refundedTotal())->toBe((float) $order->total)
        ->and($order->fresh()->payment_status)->toBe('refunded')
        ->and($this->item->fresh()->quantity)->toBe(10);

    // A panel left open on the same order has nothing more to give back.
    $late->set('returnOrderId', $order->id)->set('returnQty', [$line->id => 1])->call('submitReturn')->assertHasErrors('returnSearch');
});

it('does not take back a cancelled order', function () {
    Livewire::test(Pos::class)->call('addProduct', $this->item->id)->call('placeOrder');
    $order = Order::first();
    $order->update(['status' => 'cancelled']);

    Livewire::test(Pos::class)->call('returnSale', $order->order_number)
        ->assertHasErrors('returnSearch')->assertSet('returnOrderId', null);
});

it('prints the cash received and the change on the receipt', function () {
    Livewire::test(Pos::class)->call('addProduct', $this->item->id)->call('placeOrder');

    $this->get(route('admin.orders.receipt', ['order' => Order::first(), 'received' => 500]))
        ->assertOk()->assertSee('Cash received')->assertSee('400.00');
});
