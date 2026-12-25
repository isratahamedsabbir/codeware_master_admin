<?php

use App\Livewire\Admin\ProductDealers\Index as ProductDealersIndex;
use App\Models\ProductDealer;
use App\Models\User;
use App\Support\EnvFile;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    // EnvFile must never touch the real project .env during tests — see
    // tests/Feature/Cms/AdminSettingsEnvTest.php for the same pattern.
    $this->envPath = sys_get_temp_dir().'/product-dealers-bulk-test-'.uniqid().'.env';
    file_put_contents($this->envPath, "APP_NAME=Test\nDEALER_URL=\n");
    EnvFile::$pathOverride = $this->envPath;

    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

afterEach(function () {
    EnvFile::$pathOverride = null;
    @unlink($this->envPath);
});

it('keeps the correct breadcrumb after a wire:click round trip', function () {
    // The breadcrumb is @included from inside this component's own template
    // (see the file header comment) rather than pushed into the layout, so
    // it must keep resolving to the real page — not Livewire's internal
    // update endpoint — on every subsequent request too.
    $dealer = ProductDealer::factory()->create();

    Livewire::test(ProductDealersIndex::class)
        ->call('toggleSelect', $dealer->id)
        ->assertSee('Products')
        ->assertSee('Product Dealers')
        ->assertDontSee('Update');
});

it('selects rows from the row itself, with no per-row checkbox', function () {
    $dealers = ProductDealer::factory()->count(2)->create();

    $component = Livewire::test(ProductDealersIndex::class);

    $component->assertSet('selectedIds', []);

    $component->call('toggleSelect', $dealers[0]->id)
        ->assertNotSet('selectedIds', [])->assertDontSeeHtml('type="checkbox"');
});

it('toggles a dealer id in and out of the selection', function () {
    $dealer = ProductDealer::factory()->create();

    Livewire::test(ProductDealersIndex::class)
        ->call('toggleSelect', $dealer->id)
        ->assertSet('selectedIds', [$dealer->id])
        ->call('toggleSelect', $dealer->id)
        ->assertSet('selectedIds', []);
});

it('shows the bulk action toolbar only once something is selected', function () {
    $dealer = ProductDealer::factory()->create();

    Livewire::test(ProductDealersIndex::class)
        ->assertDontSee('Delete (')
        ->assertDontSee('Export (')
        ->call('toggleSelect', $dealer->id)
        ->assertSee('Delete (1)')
        ->assertSee('Export (1)')
        ->call('toggleSelect', $dealer->id)
        ->assertDontSee('Delete (')
        ->assertDontSee('Export (');
});

it('does not open the bulk delete modal with nothing selected', function () {
    Livewire::test(ProductDealersIndex::class)
        ->call('confirmBulkDelete')
        ->assertNotDispatched('open-modal');
});

it('opens the bulk delete confirmation modal once something is selected', function () {
    $dealer = ProductDealer::factory()->create();

    Livewire::test(ProductDealersIndex::class)
        ->call('toggleSelect', $dealer->id)
        ->call('confirmBulkDelete')
        ->assertDispatched('open-modal', name: 'product-dealer-bulk-delete');
});

it('deletes every selected dealer and clears the selection', function () {
    $dealers = ProductDealer::factory()->count(3)->create();
    $keep = ProductDealer::factory()->create();

    Livewire::test(ProductDealersIndex::class)
        ->call('toggleSelect', $dealers[0]->id)
        ->call('toggleSelect', $dealers[1]->id)
        ->call('bulkDelete')
        ->assertSet('selectedIds', [])
        ->assertDispatched('notify', message: '2 dealers deleted successfully')
        ->assertDispatched('close-modal', name: 'product-dealer-bulk-delete');

    expect(ProductDealer::find($dealers[0]->id))->toBeNull()
        ->and(ProductDealer::find($dealers[1]->id))->toBeNull()
        ->and(ProductDealer::find($dealers[2]->id))->not->toBeNull()
        ->and(ProductDealer::find($keep->id))->not->toBeNull();
});

it('uses singular wording when only one dealer is deleted', function () {
    $dealer = ProductDealer::factory()->create();

    Livewire::test(ProductDealersIndex::class)
        ->call('toggleSelect', $dealer->id)
        ->call('bulkDelete')
        ->assertDispatched('notify', message: '1 dealer deleted successfully');
});

it('disables the per-row actions for every row once a bulk selection is active', function () {
    $dealers = ProductDealer::factory()->count(2)->create();

    $component = Livewire::test(ProductDealersIndex::class);

    $component->assertSeeHtml(route('admin.product-dealers.edit', $dealers[0]->id));

    $component->call('toggleSelect', $dealers[0]->id)
        ->assertDontSeeHtml(route('admin.product-dealers.edit', $dealers[0]->id))
        ->assertDontSeeHtml(route('admin.product-dealers.edit', $dealers[1]->id));
});
