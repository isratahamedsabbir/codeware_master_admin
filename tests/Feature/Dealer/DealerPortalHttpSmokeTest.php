<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductDealer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

it('renders the dealer order show page over real HTTP', function () {
    $this->seed(RolePermissionSeeder::class);
    activateRoles('dealer');
    $user = User::factory()->create();
    $user->assignRole('dealer');
    $dealer = ProductDealer::factory()->create();
    $dealer->users()->attach($user);
    $product = Product::factory()->create(['dealer_id' => $dealer->id]);
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);

    $this->actingAs($user)
        ->get(route('dealer.orders.show', $order->id))
        ->assertOk()
        ->assertSee($order->order_number);
});
