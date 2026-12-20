<?php

use App\Livewire\Dealer\Dashboard;
use App\Livewire\Dealer\Orders\Index as OrdersIndex;
use App\Livewire\Dealer\Orders\Show as OrdersShow;
use App\Livewire\Dealer\Products\Index as ProductsIndex;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductDealer;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->dealerA = ProductDealer::factory()->create(['name' => 'Dealer A']);
    $this->dealerB = ProductDealer::factory()->create(['name' => 'Dealer B']);
    $this->dealerA->users()->attach($this->user);
    $this->actingAs($this->user);
});

it('only lists products belonging to the assigned dealer', function () {
    $mine = Product::factory()->create(['dealer_id' => $this->dealerA->id, 'name' => ['en' => 'My Widget', 'bn' => '']]);
    Product::factory()->create(['dealer_id' => $this->dealerB->id, 'name' => ['en' => 'Their Gadget', 'bn' => '']]);
    Product::factory()->create(['dealer_id' => null, 'name' => ['en' => 'Unassigned Thing', 'bn' => '']]);

    Livewire::test(ProductsIndex::class)
        ->assertSee('My Widget')
        ->assertDontSee('Their Gadget')
        ->assertDontSee('Unassigned Thing');
});

it('lists products across every dealer a user is assigned to', function () {
    $this->dealerB->users()->attach($this->user);
    Product::factory()->create(['dealer_id' => $this->dealerA->id, 'name' => ['en' => 'From A', 'bn' => '']]);
    Product::factory()->create(['dealer_id' => $this->dealerB->id, 'name' => ['en' => 'From B', 'bn' => '']]);

    Livewire::test(ProductsIndex::class)
        ->assertSee('From A')
        ->assertSee('From B');
});

it('only lists orders containing an item from the assigned dealer\'s products', function () {
    $myProduct = Product::factory()->create(['dealer_id' => $this->dealerA->id]);
    $theirProduct = Product::factory()->create(['dealer_id' => $this->dealerB->id]);

    $myOrder = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $myOrder->id, 'product_id' => $myProduct->id]);

    $theirOrder = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $theirOrder->id, 'product_id' => $theirProduct->id]);

    Livewire::test(OrdersIndex::class)
        ->assertSee($myOrder->order_number)
        ->assertDontSee($theirOrder->order_number);
});

it('shows only the assigned dealer\'s line items within a shared order, not the whole order', function () {
    $myProduct = Product::factory()->create(['dealer_id' => $this->dealerA->id]);
    $theirProduct = Product::factory()->create(['dealer_id' => $this->dealerB->id]);

    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $myProduct->id, 'item_name' => 'My Line Item']);
    OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $theirProduct->id, 'item_name' => 'Their Line Item']);

    Livewire::test(OrdersShow::class, ['orderId' => $order->id])
        ->assertSee('My Line Item')
        ->assertDontSee('Their Line Item');
});

it('404s an order that has no items from the assigned dealer at all', function () {
    $theirProduct = Product::factory()->create(['dealer_id' => $this->dealerB->id]);
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $theirProduct->id]);

    Livewire::test(OrdersShow::class, ['orderId' => $order->id])
        ->assertStatus(404);
});

it('reports correct product and order counts on the dashboard', function () {
    $myProduct = Product::factory()->create(['dealer_id' => $this->dealerA->id]);
    Product::factory()->create(['dealer_id' => $this->dealerB->id]);

    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $myProduct->id]);

    Livewire::test(Dashboard::class)
        ->assertViewHas('productsCount', 1)
        ->assertViewHas('ordersCount', 1)
        ->assertSee('Dealer A');
});
