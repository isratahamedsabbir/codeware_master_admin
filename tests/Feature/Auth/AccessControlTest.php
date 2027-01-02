<?php

use App\Livewire\Admin\Contacts\Index as ContactsIndex;
use App\Livewire\Admin\Coupons\Index as CouponsIndex;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Livewire\Admin\Orders\Pos;
use App\Livewire\Admin\Orders\Show as OrderShow;
use App\Livewire\Admin\Permissions\Index as PermissionsIndex;
use App\Livewire\Admin\Products\Form as ProductForm;
use App\Livewire\Admin\Roles\Form as RoleForm;
use App\Livewire\Admin\Roles\Index as RolesIndex;
use App\Livewire\Admin\Users\Form as UserForm;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Models\AdminActivityLog;
use App\Models\Contact;
use App\Models\Order;
use App\Models\PosShift;
use App\Models\Product;
use App\Models\User;
use App\Services\Export\ProductCsvExporter;
use App\Services\Import\ProductCsvImporter;
use App\Support\AdminAccess;
use App\Support\Stock;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Here the password prompt is real (tests/Pest.php answers it everywhere else).
    Event::forget(Authenticated::class);

    $this->seed(RolePermissionSeeder::class);
    activateRoles(...array_keys(RolePermissionSeeder::SHOP_ROLES), ...['staff', 'customer']);
    User::factory()->admin()->create();
    $this->admin = User::factory()->admin()->create(['password' => Hash::make('right-password')]);
});

function accountWith(string $role): User
{
    return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role));
}

function shopOrder(array $with = []): Order
{
    return Order::factory()->create($with + ['status' => 'pending', 'payment_status' => 'paid']);
}

// ── Accounts and roles ──────────────────────────────────────────────

it('keeps a switched-off role when the user is edited, and drops it only when unticked', function () {
    $user = accountWith('staff');
    Role::findByName('staff', 'web')->update(['status' => 'inactive']);
    $this->actingAs($this->admin);

    Livewire::test(UserForm::class, ['id' => $user->id])->set('name', 'New name')->call('save')->assertHasNoErrors();
    expect($user->fresh()->roles->pluck('name')->all())->toBe(['staff'])->and($user->fresh()->name)->toBe('New name');

    Livewire::test(UserForm::class, ['id' => $user->id])->assertSee('Switched off')
        ->set('selectedRoles', [])->call('save')->call('confirmPassword')->assertHasErrors('confirmationPassword')
        ->set('confirmationPassword', 'right-password')->call('confirmPassword');
    expect($user->fresh()->roles)->toBeEmpty();
});

it('does not hand out a switched-off role', function () {
    Role::findByName('staff', 'web')->update(['status' => 'inactive']);
    $user = User::factory()->create();

    Livewire::actingAs($this->admin)->test(UserForm::class, ['id' => $user->id])->set('selectedRoles', ['staff'])->call('save');

    expect($user->fresh()->roles)->toBeEmpty();
});

it('does not let an admin change their own roles', function () {
    Livewire::actingAs($this->admin)->test(UserForm::class, ['id' => $this->admin->id])
        ->set('selectedRoles', ['customer'])->call('save')->assertHasErrors('selectedRoles');

    expect($this->admin->fresh()->hasRole('admin'))->toBeTrue();
});

it('asks for the password before giving access, and logs what changed', function () {
    $user = User::factory()->create();

    $form = Livewire::actingAs($this->admin)->test(UserForm::class, ['id' => $user->id])
        ->set('selectedRoles', ['manager'])->call('save')->assertDispatched('open-modal', name: 'confirm-password');
    expect($user->fresh()->roles)->toBeEmpty();

    $form->set('confirmationPassword', 'wrong')->call('confirmPassword')->assertHasErrors('confirmationPassword');
    expect($user->fresh()->roles)->toBeEmpty();

    $form->set('confirmationPassword', 'right-password')->call('confirmPassword')->assertHasNoErrors();
    expect($user->fresh()->hasRole('manager'))->toBeTrue()
        ->and(AdminActivityLog::where('action', 'updated')->latest('id')->value('description'))->toContain('added: manager');
});

it('asks for the password again after half an hour and for another account', function () {
    $user = User::factory()->create();
    $ask = fn (User $as, string $role) => Livewire::actingAs($as)->test(UserForm::class, ['id' => $user->id])->set('selectedRoles', [$role])->call('save');

    $ask($this->admin, 'manager')->set('confirmationPassword', 'right-password')->call('confirmPassword');
    $ask($this->admin, 'cashier');
    expect($user->fresh()->hasRole('cashier'))->toBeTrue();

    $ask(User::factory()->admin()->create(), 'manager');
    expect($user->fresh()->hasRole('cashier'))->toBeTrue();

    $this->travel(31)->minutes();
    $ask($this->admin, 'manager');
    expect($user->fresh()->hasRole('cashier'))->toBeTrue();
});

it('stops guessing the password after five tries', function () {
    $form = Livewire::actingAs($this->admin)->test(RolesIndex::class)->call('toggleStatus', Role::findByName('staff', 'web')->id);

    foreach (range(1, 5) as $i) {
        $form->set('confirmationPassword', 'wrong')->call('confirmPassword');
    }

    $form->set('confirmationPassword', 'right-password')->call('confirmPassword')->assertHasErrors('confirmationPassword');
    expect(Role::findByName('staff', 'web')->status)->toBe('active');
});

it('records the permissions added to and taken from a role', function () {
    $this->actingAs($this->admin);
    $role = Role::findByName('cashier', 'web');

    Livewire::test(PermissionsIndex::class)->call('selectRole', $role->id)->set('selected', ['view orders'])->call('save')
        ->set('confirmationPassword', 'right-password')->call('confirmPassword');
    expect(AdminActivityLog::latest('id')->value('description'))->toBe('Role: cashier (added: view orders; removed: use pos, view dashboard)');

    Livewire::test(RoleForm::class, ['id' => $role->id])->set('selectedPermissions', ['access admin panel', 'use pos'])->call('save');
    expect(AdminActivityLog::latest('id')->value('description'))->toBe('Role: cashier (added: use pos; removed: view orders)');
});

it('keeps the name of a built-in role when its form is saved', function () {
    $role = Role::findByName('delivery_boy', 'web');

    Livewire::actingAs($this->admin)->test(RoleForm::class, ['id' => $role->id])->call('save')
        ->set('confirmationPassword', 'right-password')->call('confirmPassword');

    expect($role->fresh()->name)->toBe('delivery_boy');
});

it('logs the visits of every panel user, and of no customer', function () {
    $this->actingAs($cashier = accountWith('cashier'))->get(route('admin.dashboard'))->assertOk();
    expect(AdminActivityLog::where('user_id', $cashier->id)->where('action', 'visit')->count())->toBe(1);

    event(new Login('web', $customer = accountWith('customer'), false));
    event(new Login('web', $cashier, false));
    expect(AdminActivityLog::where('user_id', $customer->id)->count())->toBe(0)
        ->and(AdminActivityLog::where('user_id', $cashier->id)->where('action', 'login')->count())->toBe(1);
});

it('leaves roles that are already set up alone when it is seeded again', function () {
    Role::findByName('staff', 'web')->syncPermissions(['access admin panel', 'view posts']);
    Role::findByName('staff', 'web')->update(['mfa_enabled' => true]);
    Role::findByName('admin', 'web')->revokePermissionTo('manage file manager');
    Permission::findByName('view reports', 'web')->delete();

    $this->seed(RolePermissionSeeder::class);

    $staff = Role::findByName('staff', 'web');
    expect($staff->status)->toBe('active')
        ->and((bool) $staff->mfa_enabled)->toBeTrue()
        ->and($staff->permissions->pluck('name')->sort()->values()->all())->toBe(['access admin panel', 'view posts'])
        ->and(Role::findByName('admin', 'web')->hasPermissionTo('manage file manager'))->toBeFalse()
        ->and(Role::findByName('admin', 'web')->hasPermissionTo('view reports'))->toBeTrue();
});

it('upgrades an existing site: new roles switched off, inventory kept for product roles', function () {
    Role::whereIn('name', array_keys(RolePermissionSeeder::SHOP_ROLES))->get()->each->delete();
    Permission::whereIn('name', ['view inventory', 'update inventory', 'view orders'])->get()->each->delete();
    $editor = Role::create(['name' => 'editor', 'guard_name' => 'web', 'status' => 'active']);
    $editor->syncPermissions(['access admin panel', 'view products']);

    (require database_path('migrations/2027_01_02_000003_add_shop_permissions_and_roles.php'))->up();

    expect(Role::findByName('manager', 'web')->status)->toBe('inactive')
        ->and($editor->fresh()->hasPermissionTo('view inventory'))->toBeTrue()
        ->and($editor->fresh()->hasPermissionTo('update inventory'))->toBeFalse()
        ->and($editor->fresh()->hasPermissionTo('view orders'))->toBeFalse()
        ->and(Role::findByName('order-staff', 'web')->hasPermissionTo('update inventory'))->toBeFalse();
});

it('only seeds roles with permissions that exist', function () {
    foreach (RolePermissionSeeder::SHOP_ROLES as $name => $permissions) {
        expect(Role::findByName($name, 'web')->permissions->pluck('name')->sort()->values()->all())->toBe(collect($permissions)->sort()->values()->all());

        foreach ($permissions as $permission) {
            expect(in_array(str($permission)->after(' ')->toString(), [...AdminAccess::enforcedNouns(), 'admin panel', 'dashboard'], true))->toBeTrue($permission);
        }
    }
});

// ── What each shop role reaches ─────────────────────────────────────

it('opens exactly the screens of each shop role', function (string $role, array $open) {
    $this->actingAs(accountWith($role));

    $screens = [
        'orders', 'orders.pos', 'orders.export', 'reports.orders', 'coupons', 'coupons.create', 'discounts', 'flash-deals', 'vouchers',
        'voucher-purchases', 'shipping-methods', 'contacts', 'comments', 'reviews', 'subscribers', 'users', 'users.create',
        'inventory', 'products', 'products.create', 'posts', 'roles', 'permissions', 'settings', 'history', 'logs', 'payment-gateways', 'crm',
    ];

    foreach ($screens as $screen) {
        $status = $this->get(route("admin.{$screen}"))->status();
        expect($status === 403)->toBe(! in_array($screen, $open, true), "{$role} {$screen}: {$status}");
    }
})->with([
    'cashier' => ['cashier', ['orders.pos']],
    'order staff' => ['order-staff', ['orders', 'orders.export', 'users', 'inventory', 'products']],
    'inventory staff' => ['inventory-staff', ['inventory', 'products']],
    'accountant' => ['accountant', ['orders', 'orders.export', 'reports.orders', 'coupons', 'vouchers', 'voucher-purchases', 'users', 'inventory']],
    'manager' => ['manager', [
        'orders', 'orders.pos', 'orders.export', 'reports.orders', 'coupons', 'coupons.create', 'discounts', 'flash-deals', 'vouchers',
        'voucher-purchases', 'shipping-methods', 'contacts', 'comments', 'reviews', 'subscribers', 'users', 'inventory', 'products', 'products.create',
    ]],
    'staff' => ['staff', ['inventory', 'products', 'products.create', 'posts']],
]);

it('lets a view-only role look at orders but not change them', function () {
    $order = shopOrder();
    $this->actingAs(accountWith('accountant'));

    $this->get(route('admin.orders.show', $order->id))->assertOk()->assertDontSee('Update Order');
    Livewire::test(OrdersIndex::class)->call('setOrderField', $order->id, 'status', 'shipped')->assertForbidden();
    Livewire::test(OrderShow::class, ['id' => $order->id])->set('status', 'shipped')->call('updateStatus')->assertForbidden();
    Livewire::test(CouponsIndex::class)->call('confirmDelete', 1)->assertForbidden();

    expect($order->fresh()->status)->toBe('pending');
});

it('keeps refunds apart from other order changes', function () {
    $order = shopOrder();

    $this->actingAs(accountWith('order-staff'));
    Livewire::test(OrdersIndex::class)->call('setOrderField', $order->id, 'payment_status', 'refunded');
    Livewire::test(OrderShow::class, ['id' => $order->id])->set('paymentStatus', 'refunded')->call('updateStatus')->assertHasErrors('paymentStatus');
    expect($order->fresh()->payment_status)->toBe('paid');

    Livewire::test(OrdersIndex::class)->call('setOrderField', $order->id, 'status', 'processing')->assertOk();
    expect($order->fresh()->status)->toBe('processing');

    $this->actingAs(accountWith('manager'));
    Livewire::test(OrdersIndex::class)->call('setOrderField', $order->id, 'payment_status', 'refunded');
    expect($order->fresh()->payment_status)->toBe('refunded');
});

it('gives a cashier the till without refunds, other orders or other tills', function () {
    $sale = shopOrder(['source' => 'pos']);
    $online = shopOrder(['source' => 'website']);
    $cashier = accountWith('cashier');
    $own = PosShift::create(['user_id' => $cashier->id, 'opening_cash' => 1, 'opened_at' => now()]);
    $other = PosShift::create(['user_id' => $this->admin->id, 'opening_cash' => 1, 'opened_at' => now()]);
    $this->actingAs($cashier);

    Livewire::test(Pos::class)->assertDontSee('Return / refund')->call('returnSale', $sale->order_number)->assertForbidden();
    Livewire::test(Pos::class)->call('submitReturn')->assertForbidden();
    Livewire::test(Pos::class)->set('openingCash', '10')->assertOk();

    $this->get(route('admin.orders.receipt', $sale))->assertOk();
    $this->get(route('admin.orders.receipt', $online))->assertForbidden();
    $this->get(route('admin.orders.show', $sale->id))->assertForbidden();
    $this->get(route('admin.orders.pos.shift', $own))->assertOk();
    $this->get(route('admin.orders.pos.shift', $other))->assertForbidden();
});

it('shows customers to "view customers", never staff accounts', function () {
    $customer = User::factory()->create(['name' => 'Karim Buyer']);
    $manager = accountWith('manager');
    $this->actingAs(accountWith('order-staff'));

    Livewire::test(UsersIndex::class)->assertSee('Karim Buyer')->assertDontSee($manager->email)->assertDontSee($this->admin->email)
        ->set('search', $manager->email)->assertSee('No users found')
        ->call('toggleBlock', $customer->id)->assertForbidden();

    $this->get(route('admin.users.show', $customer))->assertOk();
    $this->get(route('admin.users.show', $manager))->assertNotFound();
    $this->get(route('admin.users.edit', $customer->id))->assertForbidden();
    $this->get(route('admin.users.card', $customer))->assertForbidden();
});

it('keeps the site-wide contact switches with the admin', function () {
    Contact::factory()->create();

    Livewire::actingAs(accountWith('manager'))->test(ContactsIndex::class)->assertOk()->set('emailEnabled', false)->assertForbidden();
});

it('fills a dashboard card only for who can open its screen', function () {
    shopOrder();

    Livewire::actingAs(accountWith('cashier'))->test(Dashboard::class)->assertSet('totalOrders', 0)->assertSet('totalUsers', 0);
    Livewire::actingAs(accountWith('manager'))->test(Dashboard::class)->assertSet('totalOrders', 1)->assertSet('totalUsers', 0);
});

// ── Cost prices and stock ───────────────────────────────────────────

it('hides cost prices from a role without them, and does not lose them on save', function () {
    $product = Product::factory()->published()->create([
        'quantity' => 5, 'cost_price' => 77.25,
        'variations' => [['attributes' => ['Size' => 'M'], 'quantity' => 5, 'visible' => true]],
        'variation_inventory' => ['Size: M' => ['cost_price' => 66.5]],
    ]);
    $key = Stock::key(['Size' => 'M']);
    $product->update(['variation_inventory' => [$key => ['cost_price' => 66.5]]]);

    $this->actingAs(accountWith('staff'));
    $this->get(route('admin.products.edit', $product->id))->assertOk()->assertDontSee('77.25')->assertDontSee('66.5')->assertDontSee('Cost price');
    $this->get(route('admin.inventory'))->assertOk()->assertDontSee('77.25')->assertDontSee('Stock value');

    Livewire::test(ProductForm::class, ['id' => $product->id])->set('cost_price', '1')->set('variations.0.cost_price', '1')->call('save')->assertHasNoErrors();
    expect((float) $product->fresh()->cost_price)->toBe(77.25)
        ->and($product->fresh()->variation_inventory[$key]['cost_price'])->toBe(66.5);

    $at = array_search('Cost Price', app(ProductCsvExporter::class)->headers(), true);
    expect(app(ProductCsvExporter::class)->row($product->fresh())[$at])->toBeNull();

    $this->actingAs($this->admin);
    expect(app(ProductCsvExporter::class)->row($product->fresh())[$at])->toBe(77.25);
    Livewire::test(InventoryIndex::class)->assertSee('77.25')->assertSee('Stock value');
});

it('changes stock only with the inventory permission', function () {
    $product = Product::factory()->published()->create(['quantity' => 5]);
    Role::findByName('staff', 'web')->revokePermissionTo('update inventory');
    $staff = accountWith('staff');
    $this->actingAs($staff);

    Livewire::test(InventoryIndex::class)->call('adjust', $product->id)->assertForbidden();
    Livewire::test(InventoryIndex::class)->call('setLevel', 'low')->assertOk();
    Livewire::test(ProductForm::class, ['id' => $product->id])->set('quantity', '500')->call('save')->assertHasNoErrors();
    expect((int) $product->fresh()->quantity)->toBe(5);

    $result = app(ProductCsvImporter::class)->importRow(['id' => (string) $product->id, 'name en' => 'Renamed', 'quantity' => '900', 'cost price' => '3'], true, $staff->id);
    expect((int) $product->fresh()->quantity)->toBe(5)
        ->and($product->fresh()->cost_price)->toBeNull()
        ->and(implode(' ', $result['warnings']))->toContain('may not change stock');

    $this->actingAs(accountWith('inventory-staff'));
    Livewire::test(InventoryIndex::class)->call('adjust', $product->id)->set('quantity', '3')->call('save')->assertHasNoErrors();
    expect((int) $product->fresh()->quantity)->toBe(8);
});

it('hides a product\'s orders from a role that cannot see orders', function () {
    $product = Product::factory()->published()->create();

    $this->actingAs(accountWith('staff'))->get(route('admin.products.show', $product->id))->assertOk()->assertDontSee('No orders for this product yet');
    $this->actingAs(accountWith('manager'))->get(route('admin.products.show', $product->id))->assertOk()->assertSee('No orders for this product yet');
});
