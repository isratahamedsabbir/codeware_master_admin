<?php

use App\Livewire\Frontend\AddToCartButton;
use App\Models\Product;
use App\Support\Cart;
use Livewire\Livewire;

/** A product sold in colours, with the given stock per colour. */
function colourProduct(?int $base, array $stock, array $hidden = []): Product
{
    return Product::factory()->published()->create([
        'price' => 100,
        'quantity' => $base,
        'variations' => collect($stock)->map(fn (?int $quantity, string $colour) => [
            'attributes' => ['Color' => $colour],
            'price' => '100',
            'discount_price' => null,
            'quantity' => $quantity,
            'visible' => ! in_array($colour, $hidden, true),
        ])->values()->all(),
    ]);
}

it('takes the stock of a product with options from its combinations', function () {
    expect(colourProduct(0, ['Red' => 15, 'Black' => 0])->inStock())->toBeTrue()
        ->and(colourProduct(12, ['Red' => null, 'Black' => 0])->inStock())->toBeFalse()
        ->and(colourProduct(12, ['Red' => 5, 'Black' => 0], hidden: ['Red'])->inStock())->toBeFalse();
});

it('takes the stock of a plain product from its own quantity', function () {
    expect(Product::factory()->create(['quantity' => 3])->inStock())->toBeTrue()
        ->and(Product::factory()->create(['quantity' => null])->inStock())->toBeFalse();
});

it('adds an available option of a product whose own quantity is blank', function () {
    $product = colourProduct(null, ['Red' => 15, 'Black' => 0]);

    Livewire::test(AddToCartButton::class, ['productId' => $product->id, 'requiresOptions' => true, 'hasVariations' => true])
        ->call('add', ['Color' => 'Black'])
        ->assertHasErrors('options')
        ->call('add', ['Color' => 'Red'])
        ->assertHasNoErrors();

    expect(array_sum(Cart::items()))->toBe(1);
});
