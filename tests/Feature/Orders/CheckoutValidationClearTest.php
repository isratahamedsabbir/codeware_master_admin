<?php

use App\Livewire\Frontend\Checkout;
use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Livewire\Livewire;

it('clears a field error once the shopper fills the field in', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'quantity' => 10]);
    pairPageFor($product, 'product', 'clear-error', User::factory()->create()->id);
    Cart::add($product->id);

    Livewire::test(Checkout::class)
        ->call('placeOrder')
        ->assertHasErrors(['customer_name', 'customer_phone'])
        ->set('customer_name', 'Rahim')
        ->assertHasNoErrors('customer_name')
        ->assertHasErrors('customer_phone');
});
