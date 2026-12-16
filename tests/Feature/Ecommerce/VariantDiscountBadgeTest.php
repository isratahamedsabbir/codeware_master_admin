<?php

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\UrlStructure;

use function Pest\Laravel\get;

function variantProduct(string $slug, array $variations, array $attributes = []): Product
{
    $product = Product::factory()->published()->create($attributes + [
        'price' => 1000, 'discount_price' => null, 'quantity' => 10, 'variations' => $variations,
    ]);
    pairPageFor($product, 'product', $slug, User::factory()->create()->id);

    return $product;
}

it('computes the percent off for plain, sale and variant products', function () {
    expect(Product::percentOff(1000, 750))->toBe(25)
        ->and(Product::percentOff(1000, null))->toBeNull()
        ->and(Product::percentOff(1000, 1000))->toBeNull()
        ->and(Product::percentOff(0, 0))->toBeNull();

    $plain = Product::factory()->published()->make(['price' => 947, 'discount_price' => 647, 'variations' => null]);
    expect($plain->discountPercent())->toBe(32);

    // Sale prices live on the combinations, the base price carries none.
    $variant = Product::factory()->published()->make([
        'price' => 1000, 'discount_price' => null, 'quantity' => 5,
        'variations' => [
            ['attributes' => ['Size' => 'S'], 'price' => 1000, 'quantity' => 0, 'visible' => true],
            ['attributes' => ['Size' => 'M'], 'price' => 1000, 'discount_price' => 800, 'quantity' => 4, 'visible' => true],
        ],
    ]);

    // The card opens on the first combination in stock (M), so that is the one judged.
    expect($variant->discountPercent())->toBe(20);
});

it('shows the badge on a variant product card and on its page, following the picked option', function (string $theme) {
    Setting::set('site_theme', $theme);

    $product = variantProduct('sale-shirt-'.$theme, [
        ['attributes' => ['Size' => 'M'], 'price' => 1000, 'discount_price' => 700, 'quantity' => 4, 'visible' => true],
        ['attributes' => ['Size' => 'L'], 'price' => 1000, 'quantity' => 4, 'visible' => true],
    ]);

    $card = view("theme-{$theme}::partials._product-card", ['product' => $product->load('categories', 'brand')])->render();
    expect($card)->toContain('pct: 30')->toContain('x-text="pct"');

    get(UrlStructure::path('product', $product->slug))
        ->assertOk()
        ->assertSee('discountPercent: 30', false)
        ->assertSee('x-text="discountPercent"', false);
})->with(['classic_ecommerce', 'modern_ecommerce']);
