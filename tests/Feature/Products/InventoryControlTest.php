<?php

use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Livewire\Admin\Products\Form;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Livewire\Dealer\Products\Form as DealerForm;
use App\Models\Product;
use App\Models\ProductDealer;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Import\ProductCsvImporter;
use App\Support\Stock;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function shirt(int $m = 20, int $l = 30): Product
{
    $product = Product::factory()->published()->create(['sku' => 'TEE', 'quantity' => $m + $l, 'variations' => [
        ['attributes' => ['Size' => 'M'], 'sku' => 'TEE-M', 'price' => 100, 'quantity' => $m, 'visible' => true],
        ['attributes' => ['Size' => 'L'], 'sku' => 'TEE-L', 'price' => 100, 'quantity' => $l, 'visible' => true],
    ]]);
    pairPageFor($product, 'product', 'tee', test()->admin->id);

    return $product;
}

function plainProduct(int $quantity = 50): Product
{
    $product = Product::factory()->published()->create(['quantity' => $quantity, 'price' => 100]);
    pairPageFor($product, 'product', 'mug-'.$product->id, test()->admin->id);

    return $product;
}

it('keeps a sale made while the product form was open', function () {
    $product = plainProduct(10);
    $form = Livewire::test(Form::class, ['id' => $product->id]);

    Stock::adjust($product, -3, 'sale');
    $form->call('save')->assertHasNoErrors()->assertSet('quantity', '7');
    expect($product->refresh()->quantity)->toBe(7)->and(StockMovement::count())->toBe(1);

    // +5 on what is really there, recorded with who did it.
    Stock::adjust($product, -1, 'sale');
    $form->set('quantity', '12')->call('save')->assertHasNoErrors();

    expect($product->refresh()->quantity)->toBe(11);
    $movement = StockMovement::latest('id')->first();
    expect($movement->only(['type', 'change', 'balance', 'user_id']))
        ->toBe(['type' => 'adjustment', 'change' => 5, 'balance' => 11, 'user_id' => $this->admin->id]);

    // Saving again changes nothing more.
    $form->call('save');
    expect($product->refresh()->quantity)->toBe(11);
});

it('does the same for the options of a product, and records a removed one', function () {
    $product = shirt(20, 30);
    $form = Livewire::test(Form::class, ['id' => $product->id]);

    Stock::adjust($product, -4, 'sale', ['Size' => 'M']);
    $form->set('variations.1.quantity', '35')->call('save')->assertHasNoErrors();

    expect(Stock::levels($product->refresh()))->toBe(['Size: M' => 16, 'Size: L' => 35])
        ->and($product->quantity)->toBe(51);

    $form->call('removeVariation', 1)->call('save')->assertHasNoErrors();
    $last = StockMovement::latest('id')->first();
    expect($product->refresh()->quantity)->toBe(16)
        ->and($last->variation)->toBe('Size: L')->and($last->change)->toBe(-35)->and($last->balance)->toBe(0);
});

it('protects stock and option skus in the dealer form too', function () {
    activateRoles('dealer');
    $dealer = ProductDealer::factory()->create();
    $user = User::factory()->create();
    $user->assignRole('dealer');
    $user->dealers()->attach($dealer);
    $product = shirt();
    $product->update(['dealer_id' => $dealer->id, 'cost_price' => 40]);

    $form = Livewire::actingAs($user)->test(DealerForm::class, ['id' => $product->id])->assertDontSee('cost_price');
    Stock::adjust($product, -5, 'sale', ['Size' => 'L']);
    $form->call('save')->assertHasNoErrors();

    expect(Stock::levels($product->refresh()))->toBe(['Size: M' => 20, 'Size: L' => 25])
        ->and($product->variations[0]['sku'])->toBe('TEE-M')
        ->and((float) $product->cost_price)->toBe(40.0);
});

it('records CSV changes and leaves the stock of options alone', function () {
    $plain = plainProduct(10);
    $shirt = shirt();
    $importer = app(ProductCsvImporter::class);

    $importer->importRow(['id' => (string) $plain->id, 'name en' => 'Mug', 'quantity' => '25', 'cost price' => '12.5'], true, $this->admin->id);
    $result = $importer->importRow(['id' => (string) $shirt->id, 'name en' => 'Tee', 'quantity' => '999'], true, $this->admin->id);

    expect($plain->refresh()->quantity)->toBe(25)->and((float) $plain->cost_price)->toBe(12.5)
        ->and(StockMovement::sole()->only(['change', 'note']))->toBe(['change' => 15, 'note' => 'CSV import'])
        ->and($shirt->refresh()->quantity)->toBe(50)
        ->and($result['warnings'])->toHaveCount(1);
});

it('calls a product low when one of its options is, by its own reorder level', function () {
    expect(shirt(0, 50)->stock_status)->toBe('low');

    $product = plainProduct(15);
    expect($product->stock_status)->toBe('in');
    $product->update(['reorder_level' => 20]);
    expect($product->stock_status)->toBe('low');
    $product->update(['reorder_level' => 0, 'quantity' => 1]);
    expect($product->stock_status)->toBe('in');
    $product->update(['quantity' => 0]);
    expect($product->stock_status)->toBe('out');
});

it('follows a change of the site-wide level', function () {
    $product = plainProduct(15);

    Livewire::test(ProductsIndex::class)->set('minStockQuantity', 15)->call('saveStockSettings')->assertHasNoErrors();

    expect($product->refresh()->stock_status)->toBe('low');
    Livewire::test(InventoryIndex::class)->call('setLevel', 'low')->assertViewHas('products', fn ($p) => $p->total() === 1);
});

it('alerts the admins once when an item gets low and once when it runs out', function () {
    $product = plainProduct(12);
    $titles = fn () => $this->admin->notifications()->get()->pluck('data.title')->sort()->values()->all();

    Stock::adjust($product, -1, 'sale');
    expect($titles())->toBe([]);

    Stock::adjust($product, -1, 'sale');
    Stock::adjust($product, -1, 'sale');
    expect($titles())->toBe(['Low stock']);

    Stock::adjust($product, -9, 'sale');
    expect($titles())->toBe(['Low stock', 'Out of stock']);

    Stock::adjust(shirt(11, 500), -2, 'sale', ['Size' => 'M']);
    expect($this->admin->notifications()->get()->pluck('data.message')->implode('|'))->toContain('(Size: M): 9 left');
});

it('averages the cost of stock bought at different prices', function () {
    $product = plainProduct(10);
    $product->update(['cost_price' => 100]);

    Livewire::test(InventoryIndex::class)
        ->call('adjust', $product->id)->set('quantity', '30')->set('unitCost', '120')->call('save')->assertHasNoErrors()
        ->assertViewHas('stats', fn ($stats) => $stats['value'] === 4600.0 && $stats['uncosted'] === 0);

    expect((float) $product->refresh()->cost_price)->toBe(115.0)
        ->and((float) StockMovement::sole()->unit_cost)->toBe(120.0);

    Stock::adjust($product, -1, 'sale');
    expect((float) StockMovement::latest('id')->first()->unit_cost)->toBe(115.0);

    $shirt = shirt(10, 10);
    Stock::adjust($shirt, 10, 'purchase', ['Size' => 'M'], unitCost: 50);
    expect($shirt->unitCost(['Size' => 'M']))->toBe(50.0)->and($shirt->unitCost(['Size' => 'L']))->toBeNull();
});

it('saves cost and reorder level per option without publishing them', function () {
    $product = shirt();

    Livewire::test(Form::class, ['id' => $product->id])
        ->set('cost_price', '61.25')->set('reorder_level', '5')
        ->set('variations.0.cost_price', '77.77')->set('variations.0.reorder_level', '25')
        ->call('save')->assertHasNoErrors();

    $product->refresh();
    expect($product->unitCost(['Size' => 'M']))->toBe(77.77)->and($product->unitCost(['Size' => 'L']))->toBe(61.25)
        ->and($product->reorderLevel(['Size' => 'M']))->toBe(25)->and($product->reorderLevel(['Size' => 'L']))->toBe(5)
        ->and($product->stock_status)->toBe('low');

    Livewire::test(Form::class, ['id' => $product->id])->assertSet('cost_price', '61.25')->assertSet('variations.0.cost_price', '77.77');

    foreach ([json_encode($product), $this->getJson('/api/v1/products/tee')->assertOk()->getContent(), $this->getJson('/api/v1/products')->getContent()] as $json) {
        expect($json)->not->toContain('77.77')->not->toContain('61.25')->not->toContain('cost_price');
    }
});
