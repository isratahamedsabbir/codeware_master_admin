<?php

use App\Jobs\PushToCrm;
use App\Livewire\Admin\Crm\Index as CrmIndex;
use App\Models\CrmLink;
use App\Models\CrmSync;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderPlacement;
use App\Support\Crm;
use App\Support\Outbound;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

const CRM_URL = 'https://crm.test/hook';

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();

    Http::preventStrayRequests();
    $this->secret = Crm::rotateSecret();
    $this->key = Crm::rotateApiKey();
    Crm::set('crm_enabled', '1');
    Crm::set('crm_webhook_url', CRM_URL);

    foreach (array_keys(Crm::RESOURCES) as $resource) {
        Crm::set("crm_{$resource}_direction", 'both');
    }
});

function crmPost(string $resource, array $data)
{
    return test()->withToken(test()->key)->postJson("/api/v1/crm/{$resource}", $data);
}

function crmEvents(): array
{
    return Http::recorded()->map(fn ($pair) => $pair[0]['event'])->all();
}

function crmOrder(Product $product, int $quantity = 2): Order
{
    return app(OrderPlacement::class)->placeProducts(
        [['product_id' => $product->id, 'quantity' => $quantity]],
        ['customer_name' => 'Jane', 'customer_email' => 'jane@example.com', 'customer_phone' => '01712345678', 'shipping_address' => 'Dhaka', 'payment_method' => 'cod'],
        onBehalfOfCustomer: true,
    );
}

// --- Site → CRM -----------------------------------------------------------

it('sends a changed product, signed, and links the id the CRM answers with', function () {
    Http::fake([CRM_URL => Http::response(['external_id' => 'P-9'])]);

    $product = Product::factory()->published()->create(['price' => 500]);

    Http::assertSent(function ($request) use ($product) {
        $expected = 'sha256='.hash_hmac('sha256', $request->header('X-Crm-Timestamp')[0].'.'.$request->body(), $this->secret);

        return $request['event'] === 'product.created'
            && $request['data']['site_id'] === $product->id
            && $request['data']['price'] == 500
            && $request->header('X-Crm-Signature')[0] === $expected;
    });

    expect(CrmLink::externalId('product', $product->id))->toBe('P-9')
        ->and(CrmSync::sole()->status)->toBe('done');

    $product->update(['price' => 600]);
    $product->touch();

    // The touch changed nothing the CRM knows about.
    expect(crmEvents())->toBe(['product.created', 'product.updated']);

    $product->delete();
    expect(crmEvents())->toContain('product.deleted');
});

it('sends the customer, the order with its items, and the new stock', function () {
    Http::fake([CRM_URL => Http::response([])]);
    $product = Product::factory()->published()->create(['quantity' => 10]);

    $order = crmOrder($product);

    $sent = Http::recorded()->map(fn ($pair) => $pair[0]->data());
    $orderSent = $sent->firstWhere('event', 'order.created')['data'];

    expect($orderSent['order_number'])->toBe($order->order_number)
        ->and($orderSent['items'][0]['product_id'])->toBe($product->id)
        ->and($orderSent['items'][0]['quantity'])->toBe(2)
        ->and($sent->firstWhere('event', 'product.updated')['data']['quantity'])->toBe(8)
        ->and($sent->where('data.email', 'jane@example.com')->last()['data']['phone'])->toBe('01712345678');
});

it('never sends staff, muted records, or a resource that is not shared', function () {
    Http::fake();

    // The role is given right after the account is saved, before the job runs.
    $queue = Queue::getFacadeRoot();
    Queue::fake([PushToCrm::class]);
    $boss = User::factory()->admin()->create();
    Queue::swap($queue);
    $sync = CrmSync::where('resource', 'customer')->where('record_id', $boss->id)->sole();
    app()->call([new PushToCrm($sync->id), 'handle']);
    Http::assertNothingSent();

    Crm::set('crm_customer_direction', 'pull');
    Crm::set('crm_product_direction', 'off');
    $before = Http::recorded()->count();
    User::factory()->create();
    Product::factory()->create();
    Crm::set('crm_order_direction', 'push');
    Outbound::silently(fn () => Order::factory()->create());

    expect(Http::recorded()->count())->toBe($before);

    $this->withToken($this->key)->getJson('/api/v1/crm/customers')->assertForbidden();
});

it('retries when the CRM is down and gives up after the last attempt', function () {
    Http::fake([CRM_URL => Http::response('oops', 500)]);
    $product = Product::factory()->create();

    $sync = CrmSync::sole();
    expect($sync->status)->toBe('pending')->and($sync->attempts)->toBe(1)->and($sync->response_code)->toBe(500);

    $this->artisan('crm:retry');
    expect($sync->refresh()->attempts)->toBe(1); // Not due yet.

    foreach (range(1, 5) as $i) {
        $this->travel(7)->hours();
        $this->artisan('crm:retry');
    }

    expect($sync->refresh()->status)->toBe('failed')->and($sync->attempts)->toBe(6);
    expect(Http::recorded()->map(fn ($p) => $p[0]['delivery_id'])->unique())->toHaveCount(1);
});

it('does not repeat a message the CRM refused, and survives a dead connection', function () {
    Http::fake([CRM_URL => Http::response('bad field', 422)]);
    Product::factory()->create();
    expect(CrmSync::sole()->status)->toBe('failed')->and(CrmSync::sole()->error)->toContain('bad field');

    Http::swap(new Factory);
    Http::fake(fn () => throw new ConnectionException('timed out'));
    $order = crmOrder(Product::factory()->published()->create());

    expect($order->exists)->toBeTrue()
        ->and(CrmSync::where('resource', 'order')->sole()->status)->toBe('pending');
});

it('sends several quick changes as one message with the latest data', function () {
    Queue::fake([PushToCrm::class]);
    $product = Product::factory()->create(['price' => 100]);
    $product->update(['price' => 200]);
    $product->update(['price' => 300]);

    $sync = CrmSync::sole();
    Http::fake([CRM_URL => Http::response([])]);
    app()->call([new PushToCrm($sync->id), 'handle']);

    expect(Http::recorded())->toHaveCount(1)
        ->and(Http::recorded()[0][0]['data']['price'])->toEqual(300);
});

// --- CRM → Site -----------------------------------------------------------

it('needs the CRM key and the connection switched on', function () {
    $this->getJson('/api/v1/crm/products')->assertUnauthorized();
    $this->withToken('wrong')->getJson('/api/v1/crm/products')->assertUnauthorized();
    $this->withToken($this->key)->getJson('/api/v1/crm/products')->assertOk()->assertJsonStructure(['data', 'meta']);
    $this->withToken($this->key)->getJson('/api/v1/crm/settings')->assertNotFound();

    Crm::set('crm_enabled', '0');
    $this->withToken($this->key)->getJson('/api/v1/crm/products')->assertForbidden();
});

it('keeps every CRM setting out of the public settings API', function () {
    Crm::set('crm_access_token', 'x');

    expect(Setting::where('key', 'like', 'crm\_%')->where('is_public', true)->count())->toBe(0);
    expect($this->getJson('/api/v1/settings/public')->assertOk()->getContent())->not->toContain('crm_');
});

it('creates and updates a customer without sending it back', function () {
    Http::fake();

    crmPost('customers', ['external_id' => 'C-1', 'name' => 'Rahim', 'email' => 'Rahim@Example.com'])->assertCreated();
    crmPost('customers', ['external_id' => 'C-1', 'name' => 'Rahim Uddin', 'email' => 'rahim@example.com'])
        ->assertOk()->assertJsonPath('data.name', 'Rahim Uddin')->assertJsonPath('data.external_id', 'C-1');

    expect(User::where('email', 'rahim@example.com')->count())->toBe(1);
    Http::assertNothingSent();

    crmPost('customers', ['external_id' => 'C-1', 'email' => 'other@example.com'])->assertUnprocessable();
    crmPost('customers', ['external_id' => 'C-2', 'email' => 'rahim@example.com'])->assertConflict();
});

it('cannot touch a staff account', function () {
    crmPost('customers', ['external_id' => 'C-1', 'name' => 'Hacked', 'email' => $this->admin->email])->assertUnprocessable();
    crmPost('customers', ['external_id' => 'C-1', 'site_id' => $this->admin->id, 'name' => 'Hacked'])->assertNotFound();

    expect($this->admin->refresh()->name)->not->toBe('Hacked');
});

it('creates a product with its page, then corrects price and stock', function () {
    Http::fake();

    $id = crmPost('products', ['external_id' => 'P-1', 'name' => 'Blue Mug', 'sku' => 'MUG', 'price' => 300, 'quantity' => 5])
        ->assertCreated()->assertJsonPath('data.status', 'inactive')->json('data.site_id');

    crmPost('products', ['external_id' => 'P-1', 'price' => 350, 'quantity' => 12, 'status' => 'active'])->assertOk();

    $product = Product::find($id);
    expect($product->quantity)->toBe(12)
        ->and((float) $product->price)->toBe(350.0)
        ->and($product->slug)->toBe('blue-mug')
        ->and($product->page->status)->toBe('active')
        ->and(StockMovement::where('product_id', $id)->pluck('change')->all())->toBe([5, 7]);

    Http::assertNothingSent();

    crmPost('products', ['external_id' => 'P-1', 'discount_price' => 900])->assertUnprocessable();
});

it('changes one option of a product by its sku', function () {
    Http::fake();
    $product = Product::factory()->published()->create(['quantity' => 10, 'variations' => [
        ['attributes' => ['Size' => 'M'], 'sku' => 'T-M', 'price' => 100, 'quantity' => 4],
        ['attributes' => ['Size' => 'L'], 'sku' => 'T-L', 'price' => 100, 'quantity' => 6],
    ]]);

    crmPost('products', ['external_id' => 'P-1', 'site_id' => $product->id, 'variations' => [['sku' => 'T-L', 'price' => 120, 'quantity' => 9]]])->assertOk();

    $rows = $product->refresh()->variations;
    expect($rows[0]['quantity'])->toBe(4)->and($rows[1]['quantity'])->toBe(9)->and($rows[1]['price'])->toBe(120);

    crmPost('products', ['external_id' => 'P-1', 'variations' => [['sku' => 'NOPE', 'price' => 1]]])->assertUnprocessable();
});

it('moves an order along, and returns the stock when it is cancelled', function () {
    Http::fake();
    $product = Product::factory()->published()->create(['quantity' => 10]);
    $order = crmOrder($product);

    crmPost('orders', ['external_id' => 'O-1', 'order_number' => $order->order_number, 'status' => 'processing', 'payment_status' => 'paid', 'total' => 1])->assertOk();
    expect($order->refresh()->status)->toBe('processing')
        ->and((float) $order->total)->toBeGreaterThan(1)
        ->and($order->transactions()->sole()->status)->toBe('success');

    $orderMessages = fn () => collect(crmEvents())->filter(fn ($e) => str_starts_with($e, 'order.'))->count();
    $before = $orderMessages();
    crmPost('orders', ['external_id' => 'O-1', 'status' => 'cancelled'])->assertOk();

    expect($product->refresh()->quantity)->toBe(10)
        ->and($orderMessages())->toBe($before)
        // The stock did change because of it, and that the CRM does need to hear.
        ->and(Http::recorded()->last()[0]['data']['quantity'])->toBe(10);
});

it('places a CRM order once, at the site\'s prices', function () {
    Http::fake();
    $product = Product::factory()->published()->create(['sku' => 'MUG', 'price' => 250, 'quantity' => 10]);
    $body = [
        'external_id' => 'O-1', 'payment_method' => 'cod', 'shipping_address' => 'Dhaka',
        'customer' => ['external_id' => 'C-7', 'name' => 'Karim', 'email' => 'karim@example.com', 'phone' => '01812345678'],
        'items' => [['sku' => 'MUG', 'quantity' => 2, 'unit_price' => 1]],
    ];

    crmPost('orders', $body)->assertCreated()->assertJsonPath('data.source', 'crm')->assertJsonPath('data.subtotal', 500);
    crmPost('orders', $body)->assertOk();

    $order = Order::sole();
    expect($product->refresh()->quantity)->toBe(8)
        ->and(CrmLink::externalId('customer', $order->user_id))->toBe('C-7')
        ->and(crmEvents())->not->toContain('order.created', 'order.updated');

    crmPost('orders', [...$body, 'external_id' => 'O-2', 'items' => [['sku' => 'MUG', 'quantity' => 99]]])->assertUnprocessable();
    expect(Order::count())->toBe(1)->and(CrmSync::where('status', 'failed')->where('direction', 'in')->count())->toBe(1);
});

it('lists what changed since a time', function () {
    Http::fake();
    Product::factory()->create(['updated_at' => now()->subDays(3)]);
    $new = Product::factory()->create();

    $this->withToken($this->key)->getJson('/api/v1/crm/products?updated_since='.urlencode(now()->subDay()->toIso8601String()))
        ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.site_id', $new->id);
});

// --- Admin ----------------------------------------------------------------

it('saves the connection, syncs everything and retries from the admin screen', function () {
    Http::fake([CRM_URL => Http::sequence()->push('no', 422)->push(['external_id' => 'P-1'])->push(['external_id' => 'P-1'])->push([])]);
    Product::factory()->create();
    $this->actingAs($this->admin);

    $this->get(route('admin.crm'))->assertOk()->assertSee('Webhook URL')->assertDontSee($this->secret)->assertDontSee($this->key);

    $screen = Livewire::test(CrmIndex::class)->call('retryFailed');
    expect(CrmSync::sole()->status)->toBe('done');

    $screen->call('syncAll', 'product');
    expect(CrmSync::where('status', 'done')->count())->toBe(2);

    $screen->call('testConnection')->assertDispatched('notify');
    expect(Http::recorded()->last()[0]['event'])->toBe('ping');

    $screen->set('directions.order', 'push')->set('accessToken', 'tok')->call('save')->assertHasNoErrors()->assertSet('accessToken', '');
    expect(Crm::direction('order'))->toBe('push')->and(Crm::accessToken())->toBe('tok');

    $screen->set('directions.order', 'sideways')->call('save')->assertHasErrors('directions.order');

    activateRoles('staff');
    $staff = User::factory()->create();
    $staff->assignRole('staff');
    $this->actingAs($staff)->get(route('admin.crm'))->assertForbidden();
});
