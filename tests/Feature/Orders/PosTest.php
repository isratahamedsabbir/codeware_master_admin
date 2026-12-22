<?php

use App\Livewire\Admin\Orders\Pos;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('renders the POS screen with products', function () {
    Product::factory()->published()->create(['name' => ['en' => 'Pos Gadget', 'bn' => ''], 'price' => 100, 'quantity' => 5]);

    $this->get(route('admin.orders.pos'))->assertOk()->assertSee('Pos Gadget');
});

it('places a walk-in sale as a delivered, paid POS order without creating an account', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);
    $users = User::count();

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('addProduct', $product->id)
        ->set('discount', '30')
        ->set('extraCharge', '10')
        ->set('received', '200')
        ->call('placeOrder')
        ->assertHasNoErrors()
        ->assertSee('Sale complete')
        ->assertSee('Change given')
        ->assertSet('lastChange', 20.0);

    $order = Order::latest('id')->first();

    expect($order->source)->toBe('pos')
        ->and($order->status)->toBe('delivered')
        ->and($order->payment_status)->toBe('paid')
        ->and($order->customer_name)->toBe('Walk-in customer')
        ->and((float) $order->subtotal)->toBe(200.0)
        ->and((float) $order->discount)->toBe(30.0)
        ->and((float) $order->extra_charge)->toBe(10.0)
        ->and((float) $order->total)->toBe(180.0)
        ->and(User::count())->toBe($users);
});

it('refuses an empty cart', function () {
    Livewire::test(Pos::class)->call('placeOrder')->assertHasErrors('cart');

    expect(Order::count())->toBe(0);
});

it('adds a chosen variation to the cart and records it on the order', function () {
    $product = Product::factory()->published()->create([
        'price' => 100, 'discount_price' => null, 'quantity' => 5,
        'variations' => [
            ['attributes' => ['Size' => 'S'], 'price' => 100, 'quantity' => 0, 'visible' => true],
            ['attributes' => ['Size' => 'M'], 'price' => 150, 'quantity' => 4, 'visible' => true],
        ],
    ]);

    $component = Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->assertSet('pickingProductId', $product->id)
        ->assertSee('4 in stock')
        ->call('chooseVariation', 0)   // S is out of stock
        ->assertSet('cart', [])
        ->call('chooseVariation', 1)
        ->assertSet('pickingProductId', null)
        ->call('placeOrder')
        ->assertHasNoErrors();

    $item = Order::latest('id')->first()->items()->first();

    expect($item->variations)->toBe(['Size' => 'M'])
        ->and((float) $item->unit_price)->toBe(150.0);
});

it('adds the product when Enter is pressed on an exact SKU', function () {
    $product = Product::factory()->published()->create(['sku' => 'SCAN-001', 'price' => 50, 'discount_price' => null, 'quantity' => 3]);

    Livewire::test(Pos::class)
        ->set('search', 'SCAN-001')
        ->call('addFirst')
        ->assertSet('search', '')
        ->assertSet('cart.0.product_id', $product->id);
});

it('filters the grid by category and brand', function () {
    $brand = \App\Models\ProductBrand::factory()->create(['name' => ['en' => 'Acme Brand', 'bn' => ''], 'status' => 'active']);
    $category = \App\Models\ProductCategory::factory()->create(['name' => ['en' => 'Tools Cat', 'bn' => ''], 'status' => 'active']);

    $match = Product::factory()->published()->create(['name' => ['en' => 'Matching Item', 'bn' => ''], 'brand_id' => $brand->id]);
    $match->categories()->attach($category->id);
    Product::factory()->published()->create(['name' => ['en' => 'Other Item', 'bn' => '']]);

    Livewire::test(Pos::class)
        ->assertSee('Acme Brand')
        ->assertSee('Tools Cat')
        ->set('brandId', (string) $brand->id)
        ->assertSee('Matching Item')
        ->assertDontSee('Other Item')
        ->call('resetFilters')
        ->set('categoryId', (string) $category->id)
        ->assertSee('Matching Item')
        ->assertDontSee('Other Item');
});

it('creates a customer account from the name and email given at the POS and links the order to it', function () {
    \Illuminate\Support\Facades\Queue::fake();
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->set('customerName', 'Rina Akter')
        ->set('customerPhone', '01711000000')
        ->set('customerEmail', 'Rina@Example.com')
        ->call('placeOrder')
        ->assertHasNoErrors();

    $user = User::where('email', 'rina@example.com')->first();
    $order = Order::latest('id')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Rina Akter')
        ->and($order->user_id)->toBe($user->id)
        ->and($order->customer_phone)->toBe('01711000000');

    \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendGuestAccountClaimEmail::class);
});

it('reuses the existing account when the email already has one', function () {
    $existing = User::factory()->create(['email' => 'known@example.com']);
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);
    $users = User::count();

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->set('customerEmail', 'known@example.com')
        ->call('placeOrder')
        ->assertHasNoErrors();

    expect(User::count())->toBe($users)
        ->and(Order::latest('id')->first()->user_id)->toBe($existing->id);
});

it('starts a new sale when a product is tapped while the receipt is showing', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('placeOrder')
        ->assertSet('cart', [])
        ->assertSee('Sale complete')
        ->call('addProduct', $product->id)
        ->assertSet('lastOrderId', null)
        ->assertSet('cart.0.product_id', $product->id)
        ->assertDontSee('Sale complete');
});
