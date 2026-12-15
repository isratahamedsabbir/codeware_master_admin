<?php

use App\Livewire\Frontend\AddToCartButton;
use App\Livewire\Frontend\LandingOrder;
use App\Models\Product;
use Livewire\Livewire;

it('shows a variant note on the product page picker and the landing order form', function () {
    $product = Product::factory()->published()->create([
        'price' => 100,
        'variations' => [[
            'attributes' => ['Weight' => '1 Kg'], 'price' => 100, 'discount_price' => null,
            'quantity' => 5, 'visible' => true, 'note' => 'Packed fresh every Friday',
        ]],
    ]);

    Livewire::test(AddToCartButton::class, ['productId' => $product->id, 'showPicker' => true])
        ->assertSee('Packed fresh every Friday', false);

    Livewire::test(LandingOrder::class, ['productId' => $product->id])
        ->assertSee('Packed fresh every Friday');
});
