<?php

use App\Livewire\Admin\ProductDealers\Form as ProductDealerForm;
use App\Livewire\Admin\ProductDealers\Index as ProductDealerIndex;
use App\Livewire\Admin\Products\Form as ProductForm;
use App\Models\Product;
use App\Models\ProductDealer;
use App\Models\User;
use App\Support\EnvFile;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // EnvFile must never touch the real project .env during tests — see
    // tests/Feature/Cms/AdminSettingsEnvTest.php for the same pattern.
    $this->envPath = sys_get_temp_dir().'/product-dealers-test-'.uniqid().'.env';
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

test('guests and non-admins are blocked from the product dealers screen', function () {
    auth()->logout();
    $this->get(route('admin.product-dealers'))->assertRedirect('/login');

    $this->actingAs(User::factory()->create());
    $this->get(route('admin.product-dealers'))->assertForbidden();
});

it('renders the product dealers index with existing dealers', function () {
    ProductDealer::factory()->create(['name' => 'Acme Supplies']);

    Livewire::test(ProductDealerIndex::class)
        ->assertOk()
        ->assertSee('Acme Supplies');
});

it('shows a Settings modal to edit the dealer portal url for an admin, but not for staff', function () {
    $this->get(route('admin.product-dealers'))
        ->assertOk()
        ->assertSee('dealer-url-settings', false);

    $this->seed(RolePermissionSeeder::class);
    activateRoles('staff');
    $staff = User::factory()->create();
    $staff->assignRole('staff');

    $this->actingAs($staff)
        ->get(route('admin.product-dealers'))
        ->assertOk()
        ->assertDontSee('dealer-url-settings', false);
});

it('blocks staff from saving the dealer portal url even by calling the component method directly', function () {
    $this->seed(RolePermissionSeeder::class);
    $staff = User::factory()->create();
    $staff->assignRole('staff');

    Livewire::actingAs($staff)
        ->test(ProductDealerIndex::class)
        ->set('dealerUrl', 'https://dealer.codeware.com')
        ->call('saveDealerUrl')
        ->assertForbidden();

    expect(EnvFile::get('DEALER_URL'))->toBe('');
});

it('loads the current dealer portal url into the settings modal', function () {
    EnvFile::set(['DEALER_URL' => 'https://dealer.codeware.test']);

    Livewire::test(ProductDealerIndex::class)
        ->assertSet('dealerUrl', 'https://dealer.codeware.test');
});

it('saves a new dealer portal url', function () {
    Livewire::test(ProductDealerIndex::class)
        ->set('dealerUrl', 'https://dealer.codeware.com')
        ->call('saveDealerUrl');

    expect(EnvFile::get('DEALER_URL'))->toBe('https://dealer.codeware.com');
});

it('rejects an invalid dealer portal url', function () {
    Livewire::test(ProductDealerIndex::class)
        ->set('dealerUrl', 'not-a-url')
        ->call('saveDealerUrl')
        ->assertHasErrors(['dealerUrl']);
});

it('allows clearing the dealer portal url', function () {
    EnvFile::set(['DEALER_URL' => 'https://dealer.codeware.test']);

    Livewire::test(ProductDealerIndex::class)
        ->set('dealerUrl', '')
        ->call('saveDealerUrl')
        ->assertHasNoErrors();

    expect(EnvFile::get('DEALER_URL'))->toBe('');
});

it('filters dealers by search', function () {
    ProductDealer::factory()->create(['name' => 'Acme Supplies']);
    ProductDealer::factory()->create(['name' => 'Globex Trading']);

    Livewire::test(ProductDealerIndex::class)
        ->set('search', 'Acme')
        ->assertSee('Acme Supplies')
        ->assertDontSee('Globex Trading');
});

it('creates a dealer, active by default', function () {
    Livewire::test(ProductDealerForm::class)
        ->set('name', 'Acme Supplies')
        ->set('logo', '/storage/media/acme.png')
        ->call('save');

    $dealer = ProductDealer::sole();
    expect($dealer->name)->toBe('Acme Supplies')
        ->and($dealer->logo)->toBe('/storage/media/acme.png')
        ->and($dealer->status)->toBe('active');
});

it('creates a dealer with an address', function () {
    Livewire::test(ProductDealerForm::class)
        ->set('name', 'Acme Supplies')
        ->set('address', '123 Market St')
        ->call('save');

    $dealer = ProductDealer::sole();
    expect($dealer->address)->toBe('123 Market St');
});

it('creates a dealer with a mobile number and email', function () {
    Livewire::test(ProductDealerForm::class)
        ->set('name', 'Acme Supplies')
        ->set('mobile', '+880 1234-567890')
        ->set('email', 'acme@example.com')
        ->call('save');

    $dealer = ProductDealer::sole();
    expect($dealer->mobile)->toBe('+880 1234-567890')
        ->and($dealer->email)->toBe('acme@example.com');
});

it('rejects an invalid dealer email', function () {
    Livewire::test(ProductDealerForm::class)
        ->set('name', 'Acme Supplies')
        ->set('email', 'not-an-email')
        ->call('save')
        ->assertHasErrors(['email']);
});

it('loads an existing dealer\'s mobile and email into the form', function () {
    $dealer = ProductDealer::factory()->create(['mobile' => '+880 1234-567890', 'email' => 'acme@example.com']);

    Livewire::test(ProductDealerForm::class, ['id' => $dealer->id])
        ->assertSet('mobile', '+880 1234-567890')
        ->assertSet('email', 'acme@example.com');
});

it('rejects a duplicate dealer name', function () {
    ProductDealer::factory()->create(['name' => 'Acme Supplies']);

    Livewire::test(ProductDealerForm::class)
        ->set('name', 'Acme Supplies')
        ->call('save')
        ->assertHasErrors(['name']);
});

it('updates an existing dealer, allowing it to keep its own name', function () {
    $dealer = ProductDealer::factory()->create(['name' => 'Acme Supplies', 'status' => 'active']);

    Livewire::test(ProductDealerForm::class, ['id' => $dealer->id])
        ->assertSet('name', 'Acme Supplies')
        ->set('name', 'Acme Global Supplies')
        ->call('save');

    expect($dealer->fresh()->name)->toBe('Acme Global Supplies');
});

it('does not reset an inactive dealer back to active when saved from the form', function () {
    $dealer = ProductDealer::factory()->inactive()->create(['name' => 'Acme Supplies']);

    Livewire::test(ProductDealerForm::class, ['id' => $dealer->id])
        ->set('name', 'Acme Global Supplies')
        ->call('save');

    expect($dealer->fresh()->status)->toBe('inactive');
});

it('toggles a dealer\'s status from the index', function () {
    $dealer = ProductDealer::factory()->create(['status' => 'active']);

    Livewire::test(ProductDealerIndex::class)
        ->call('toggleStatus', $dealer->id);

    expect($dealer->refresh()->status)->toBe('inactive');
});

it('deletes a dealer, leaving products that used it with no dealer', function () {
    $dealer = ProductDealer::factory()->create();
    $product = Product::factory()->create(['dealer_id' => $dealer->id]);

    Livewire::test(ProductDealerIndex::class)
        ->call('confirmDelete', $dealer->id)
        ->call('delete');

    expect(ProductDealer::find($dealer->id))->toBeNull();
    expect($product->fresh()->dealer)->toBeNull();
});

it('hides the product form\'s Dealer card while the dealer role is deactivated, keeping any existing assignment', function () {
    activateRoles('dealer');
    $dealer = ProductDealer::factory()->create(['name' => 'Acme Supplies']);

    Livewire::test(ProductForm::class)
        ->assertOk()
        ->assertSee('Dealer')
        ->assertSee('Acme Supplies');

    Role::where('name', 'dealer')->update(['status' => 'inactive']);

    // The card is gone, but dealer_id is left on the component rather than
    // nulled, so saving through the hidden card can't silently drop a product's
    // dealer — it reappears the moment the role is switched back on.
    $product = Product::factory()->create(['dealer_id' => $dealer->id]);

    Livewire::test(ProductForm::class, ['id' => $product->id])
        ->assertOk()
        ->assertDontSee('Acme Supplies')
        ->assertSet('dealer_id', $dealer->id)
        ->call('save');

    expect($product->fresh()->dealer_id)->toBe($dealer->id);
});
