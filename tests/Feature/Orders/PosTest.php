<?php

use App\Jobs\SendGuestAccountClaimEmail;
use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Livewire\Admin\Orders\Pos;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PosHeldSale;
use App\Models\PosShift;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('renders the POS screen with products', function () {
    Product::factory()->published()->create(['name' => ['en' => 'Pos Gadget', 'bn' => ''], 'price' => 100, 'quantity' => 5]);

    $this->get(route('admin.orders.pos'))->assertOk()->assertSee('Pos Gadget');
});

it('places a walk-in sale as a delivered, paid POS order without creating an account', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);
    $users = User::count();

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('addProduct', $product->id)
        ->set('discount', '30')
        ->set('extraCharge', '10')
        ->set('received', '200')
        ->call('placeOrder')
        ->assertHasNoErrors()
        ->assertSee('Sale complete')
        ->assertSee('Change given')
        ->assertSet('lastChange', 20.0);

    $order = Order::latest('id')->first();

    expect($order->source)->toBe('pos')
        ->and($order->status)->toBe('delivered')
        ->and($order->payment_status)->toBe('paid')
        ->and($order->customer_name)->toBe('Walk-in customer')
        ->and((float) $order->subtotal)->toBe(200.0)
        ->and((float) $order->discount)->toBe(30.0)
        ->and((float) $order->extra_charge)->toBe(10.0)
        ->and((float) $order->total)->toBe(180.0)
        ->and(User::count())->toBe($users);
});

it('refuses an empty cart', function () {
    Livewire::test(Pos::class)->call('placeOrder')->assertHasErrors('cart');

    expect(Order::count())->toBe(0);
});

it('adds a chosen variation to the cart and records it on the order', function () {
    $product = Product::factory()->published()->create([
        'price' => 100, 'discount_price' => null, 'quantity' => 5,
        'variations' => [
            ['attributes' => ['Size' => 'S'], 'price' => 100, 'quantity' => 0, 'visible' => true],
            ['attributes' => ['Size' => 'M'], 'price' => 150, 'quantity' => 4, 'visible' => true],
        ],
    ]);

    $component = Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->assertSet('pickingProductId', $product->id)
        ->assertSee('4 in stock')
        ->call('chooseVariation', 0)   // S is out of stock
        ->assertSet('cart', [])
        ->call('chooseVariation', 1)
        ->assertSet('pickingProductId', null)
        ->call('placeOrder')
        ->assertHasNoErrors();

    $item = Order::latest('id')->first()->items()->first();

    expect($item->variations)->toBe(['Size' => 'M'])
        ->and((float) $item->unit_price)->toBe(150.0);
});

it('adds the product when Enter is pressed on an exact SKU', function () {
    $product = Product::factory()->published()->create(['sku' => 'SCAN-001', 'price' => 50, 'discount_price' => null, 'quantity' => 3]);

    Livewire::test(Pos::class)
        ->set('search', 'SCAN-001')
        ->call('addFirst')
        ->assertSet('search', '')
        ->assertSet('cart.0.product_id', $product->id);
});

it('filters the grid by category and brand', function () {
    $brand = ProductBrand::factory()->create(['name' => ['en' => 'Acme Brand', 'bn' => ''], 'status' => 'active']);
    $category = ProductCategory::factory()->create(['name' => ['en' => 'Tools Cat', 'bn' => ''], 'status' => 'active']);

    $match = Product::factory()->published()->create(['name' => ['en' => 'Matching Item', 'bn' => ''], 'brand_id' => $brand->id]);
    $match->categories()->attach($category->id);
    Product::factory()->published()->create(['name' => ['en' => 'Other Item', 'bn' => '']]);

    Livewire::test(Pos::class)
        ->assertSee('Acme Brand')
        ->assertSee('Tools Cat')
        ->set('brandId', (string) $brand->id)
        ->assertSee('Matching Item')
        ->assertDontSee('Other Item')
        ->call('resetFilters')
        ->set('categoryId', (string) $category->id)
        ->assertSee('Matching Item')
        ->assertDontSee('Other Item');
});

it('creates a customer account from the name and email given at the POS and links the order to it', function () {
    Queue::fake();
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->set('customerName', 'Rina Akter')
        ->set('customerPhone', '01711000000')
        ->set('customerEmail', 'Rina@Example.com')
        ->call('placeOrder')
        ->assertHasNoErrors();

    $user = User::where('email', 'rina@example.com')->first();
    $order = Order::latest('id')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Rina Akter')
        ->and($order->user_id)->toBe($user->id)
        ->and($order->customer_phone)->toBe('01711000000');

    Queue::assertPushed(SendGuestAccountClaimEmail::class);
});

it('reuses the existing account when the email already has one', function () {
    $existing = User::factory()->create(['email' => 'known@example.com']);
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);
    $users = User::count();

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->set('customerEmail', 'known@example.com')
        ->call('placeOrder')
        ->assertHasNoErrors();

    expect(User::count())->toBe($users)
        ->and(Order::latest('id')->first()->user_id)->toBe($existing->id);
});

it('starts a new sale when a product is tapped while the receipt is showing', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('placeOrder')
        ->assertSet('cart', [])
        ->assertSee('Sale complete')
        ->call('addProduct', $product->id)
        ->assertSet('lastOrderId', null)
        ->assertSet('cart.0.product_id', $product->id)
        ->assertDontSee('Sale complete');
});

// ───────────────────────── Barcode, stock, cashier ─────────────────────────

it('adds the product when its barcode is scanned', function () {
    $product = Product::factory()->published()->create(['barcode' => '8901234567890', 'price' => 50, 'discount_price' => null, 'quantity' => 3]);

    Livewire::test(Pos::class)
        ->set('search', '8901234567890')
        ->call('addFirst')
        ->assertSet('cart.0.product_id', $product->id);
});

it('adds an option combination when its own SKU is scanned', function () {
    $product = Product::factory()->published()->create([
        'price' => 100, 'discount_price' => null, 'quantity' => 5,
        'variations' => [['attributes' => ['Size' => 'M'], 'sku' => 'TEE-M', 'price' => 100, 'quantity' => 4, 'visible' => true]],
    ]);

    Livewire::test(Pos::class)
        ->set('search', 'TEE-M')
        ->call('addFirst')
        ->assertSet('cart.0.product_id', $product->id)
        ->assertSet('cart.0.attributes', ['Size' => 'M']);
});

it('takes stock down with the sale, records the cashier and a stock movement', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('addProduct', $product->id)
        ->call('placeOrder')
        ->assertHasNoErrors();

    $order = Order::latest('id')->first();

    expect($product->fresh()->quantity)->toBe(3)
        ->and($order->cashier_id)->toBe($this->admin->id)
        ->and(StockMovement::where('product_id', $product->id)->where('type', 'sale')->first())
        ->change->toBe(-2)
        ->balance->toBe(3);
});

it('takes the sold option out of its own stock', function () {
    $product = Product::factory()->published()->create([
        'price' => 100, 'discount_price' => null, 'quantity' => 10,
        'variations' => [['attributes' => ['Size' => 'M'], 'price' => 100, 'quantity' => 4, 'visible' => true]],
    ]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('chooseVariation', 0)
        ->call('placeOrder')
        ->assertHasNoErrors();

    $product->refresh();

    expect($product->variations[0]['quantity'])->toBe(3)->and($product->quantity)->toBe(9);
});

it('will not put more in the cart than is in stock', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 1]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('addProduct', $product->id)
        ->assertSet('cart.0.quantity', 1);
});

// ───────────────────────── Discounts, split payment ─────────────────────────

it('applies a percentage discount and a per-line discount', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 9]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('addProduct', $product->id)
        ->set('cart.0.discount', '20')      // 200 - 20 = 180
        ->set('discountType', 'percent')
        ->set('discount', '10')             // 10% of 180 = 18
        ->call('placeOrder')
        ->assertHasNoErrors();

    $order = Order::latest('id')->first();

    expect((float) $order->discount)->toBe(38.0)->and((float) $order->total)->toBe(162.0);
});

it('records a split payment and one transaction per part', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);
    PaymentGateway::factory()->create(['code' => 'bkash', 'name' => 'bKash', 'is_enabled' => true]);

    $c = Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->set('splits', [['method' => 'cod', 'amount' => '60'], ['method' => 'bkash', 'amount' => '30']])
        ->call('placeOrder')
        ->assertHasErrors('cart');   // 90 != 100

    $c->set('splits', [['method' => 'cod', 'amount' => '60'], ['method' => 'bkash', 'amount' => '40']])
        ->call('placeOrder')
        ->assertHasNoErrors();

    $order = Order::latest('id')->first();

    expect($order->payment_breakdown)->toHaveCount(2)
        ->and($order->transactions()->count())->toBe(2)
        ->and($order->transactions()->where('status', 'success')->sum('amount'))->toEqual(100);
});

// ───────────────────────── Hold & resume ─────────────────────────

it('holds a sale and resumes it later', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->set('customerName', 'Held Customer')
        ->call('holdSale')
        ->assertSet('cart', [])
        ->assertSet('customerName', '');

    $held = PosHeldSale::first();
    expect($held)->not->toBeNull();

    Livewire::test(Pos::class)
        ->call('resumeHeld', $held->id)
        ->assertSet('cart.0.product_id', $product->id)
        ->assertSet('customerName', 'Held Customer');

    expect(PosHeldSale::count())->toBe(0);
});

// ───────────────────────── Customer lookup ─────────────────────────

it('finds a past customer by phone and fills the form', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 9]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->set('customerName', 'Karim')->set('customerPhone', '01811223344')
        ->call('placeOrder');

    $past = Order::latest('id')->first();

    Livewire::test(Pos::class)
        ->set('customerLookup', '01811')
        ->assertSee('Karim')
        ->call('pickCustomer', $past->id)
        ->assertSet('customerPhone', '01811223344')
        ->assertSet('customerName', 'Karim')
        ->assertSet('customerEmail', '');
});

// ───────────────────────── Register / shift ─────────────────────────

it('opens a register, counts the sales and closes it with the cash difference', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 9]);

    Livewire::test(Pos::class)
        ->set('openingCash', '500')
        ->call('openShift')
        ->assertHasNoErrors()
        ->call('addProduct', $product->id)
        ->call('placeOrder')
        ->set('showShift', true)
        ->assertSee('600.00')          // 500 opening + 100 cash sale
        ->set('countedCash', '590')
        ->call('closeShift')
        ->assertHasNoErrors();

    $shift = PosShift::first();

    expect($shift->closed_at)->not->toBeNull()
        ->and((float) $shift->expected_cash)->toBe(600.0)
        ->and((float) $shift->difference)->toBe(-10.0);

    $this->get(route('admin.orders.pos.shift', $shift))->assertOk()->assertSee('Z-report');
});

// ───────────────────────── Returns ─────────────────────────

it('refunds returned items and puts them back in stock', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('addProduct', $product->id)
        ->call('placeOrder');

    $order = Order::latest('id')->first();
    $item = $order->items()->first();
    expect($product->fresh()->quantity)->toBe(3);

    Livewire::test(Pos::class)
        ->set('showReturn', true)
        ->set('returnSearch', $order->order_number)
        ->call('findReturnOrder')
        ->assertSet('returnOrderId', $order->id)
        ->set('returnQty', [$item->id => 1])
        ->call('submitReturn')
        ->assertHasNoErrors();

    $order->refresh();

    expect((float) $order->refundedTotal())->toBe(100.0)
        ->and($order->payment_status)->toBe('paid')
        ->and($product->fresh()->quantity)->toBe(4);

    Livewire::test(Pos::class)
        ->set('showReturn', true)
        ->set('returnSearch', $order->order_number)
        ->call('findReturnOrder')
        ->set('returnQty', [$item->id => 1])
        ->call('submitReturn');

    expect($order->fresh()->payment_status)->toBe('refunded')->and($product->fresh()->quantity)->toBe(5);
});

it('refuses a return for an unknown order', function () {
    Livewire::test(Pos::class)
        ->set('showReturn', true)
        ->set('returnSearch', 'NOPE-1')
        ->call('findReturnOrder')
        ->assertHasErrors('returnSearch');
});

// ───────────────────────── Receipt, inventory ─────────────────────────

it('prints the 80mm receipt with the cashier', function () {
    $product = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)->call('addProduct', $product->id)->call('placeOrder');
    $order = Order::latest('id')->first();

    $this->get(route('admin.orders.receipt', $order))->assertOk()->assertSee($order->order_number)->assertSee($this->admin->name);
});

it('adjusts stock from the inventory page and logs the movement', function () {
    $product = Product::factory()->published()->create(['quantity' => 5]);

    Livewire::test(InventoryIndex::class)
        ->call('adjust', $product->id)
        ->set('quantity', '7')
        ->call('save')
        ->assertHasNoErrors();

    expect($product->fresh()->quantity)->toBe(12)
        ->and(StockMovement::where('product_id', $product->id)->first())->type->toBe('purchase');

    Livewire::test(InventoryIndex::class)
        ->call('adjust', $product->id)
        ->call('setMode', 'set')
        ->set('quantity', '4')
        ->call('save');

    expect($product->fresh()->quantity)->toBe(4);

    $this->get(route('admin.inventory'))->assertOk();
});

describe('Send Money (manual) payments', function () {
    beforeEach(function () {
        PaymentGateway::factory()->create(['code' => 'manual_bkash', 'name' => 'bKash (Send Money)', 'is_enabled' => true]);
        $this->item = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);
    });

    it('asks for the sender number and TrxID', function () {
        Livewire::test(Pos::class)
            ->call('addProduct', $this->item->id)
            ->set('paymentMethod', 'manual_bkash')
            ->call('placeOrder')
            ->assertHasErrors(['payerNumber' => 'required', 'trxId' => 'required']);

        expect(Order::count())->toBe(0);
    });

    it('rejects a TrxID with symbols', function () {
        Livewire::test(Pos::class)
            ->call('addProduct', $this->item->id)
            ->set('paymentMethod', 'manual_bkash')
            ->set('payerNumber', '01711111111')
            ->set('trxId', 'AB-12!')
            ->call('placeOrder')
            ->assertHasErrors(['trxId']);
    });

    it('records them on the payment and refuses the same TrxID twice', function () {
        $sale = fn () => Livewire::test(Pos::class)
            ->call('addProduct', $this->item->id)
            ->set('paymentMethod', 'manual_bkash')
            ->set('payerNumber', '01711111111')
            ->set('trxId', '8n7a6d5ee7')
            ->call('placeOrder');

        $sale()->assertHasNoErrors();

        $order = Order::firstOrFail();
        $transaction = $order->transactions()->first();
        expect($transaction->meta)->toBe(['trx_id' => '8N7A6D5EE7', 'payer_number' => '01711111111'])
            ->and($transaction->status)->toBe('success');

        $sale()->assertHasErrors(['trxId']);
        expect(Order::count())->toBe(1);
    });

    it('needs the details on the Send Money row of a split payment only', function () {
        Livewire::test(Pos::class)
            ->call('addProduct', $this->item->id)
            ->set('splits', [
                ['method' => 'cod', 'amount' => '40'],
                ['method' => 'manual_bkash', 'amount' => '60'],
            ])
            ->call('placeOrder')
            ->assertHasErrors(['splits.1.payer_number', 'splits.1.trx_id'])
            ->assertHasNoErrors(['splits.0.payer_number'])
            ->set('splits.1.payer_number', '01711111111')
            ->set('splits.1.trx_id', 'TRX123456')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::firstOrFail();
        expect($order->transactions()->where('payment_method', 'manual_bkash')->first()->meta['trx_id'])->toBe('TRX123456')
            ->and($order->transactions()->where('payment_method', 'cod')->first()->meta)->toBeNull();
    });
});

describe('Send Money modal', function () {
    beforeEach(function () {
        PaymentGateway::factory()->create(['code' => 'manual_bkash', 'name' => 'bKash (Send Money)', 'is_enabled' => true]);
        $this->item = Product::factory()->published()->create(['price' => 100, 'discount_price' => null, 'quantity' => 5]);
    });

    it('opens when a Send Money method is picked, and not for cash', function () {
        Livewire::test(Pos::class)
            ->set('paymentMethod', 'manual_bkash')
            ->assertSet('manualTarget', 'single')
            ->assertSee('payment details')
            ->call('closeManual')
            ->assertSet('manualTarget', null)
            ->set('paymentMethod', 'cod')
            ->assertSet('manualTarget', null);
    });

    it('keeps the modal open until valid details are saved', function () {
        Livewire::test(Pos::class)
            ->set('paymentMethod', 'manual_bkash')
            ->call('saveManual')
            ->assertHasErrors(['payerNumber', 'trxId'])
            ->assertSet('manualTarget', 'single')
            ->set('payerNumber', '01711111111')
            ->set('trxId', 'ABC12345')
            ->call('saveManual')
            ->assertHasNoErrors()
            ->assertSet('manualTarget', null)
            ->assertSee('TrxID ABC12345');
    });

    it('reopens on placing the sale without details, and opens per split row', function () {
        Livewire::test(Pos::class)
            ->call('addProduct', $this->item->id)
            ->set('paymentMethod', 'manual_bkash')
            ->call('closeManual')
            ->call('placeOrder')
            ->assertHasErrors(['trxId'])
            ->assertSet('manualTarget', 'single');

        Livewire::test(Pos::class)
            ->call('addProduct', $this->item->id)
            ->call('toggleSplit')
            ->set('splits.1.method', 'manual_bkash')
            ->assertSet('manualTarget', '1');
    });
});

describe('Customer ID lookup', function () {
    it('fills the customer details from a customer ID, phone from their last order', function () {
        $customer = User::factory()->create(['name' => 'Rina Akter', 'email' => 'rina@example.com']);
        Order::factory()->create(['user_id' => $customer->id, 'customer_phone' => '01712345678']);

        Livewire::test(Pos::class)
            ->set('customerLookup', strtolower($customer->code))
            ->call('findCustomer')
            ->assertHasNoErrors()
            ->assertSet('customerName', 'Rina Akter')
            ->assertSet('customerEmail', 'rina@example.com')
            ->assertSet('customerPhone', '01712345678')
            ->assertSet('customerCode', $customer->code)
            ->assertSet('customerLookup', '');
    });

    it('lists accounts matching the ID typed and fills on a click', function () {
        $customer = User::factory()->create(['name' => 'Karim Uddin']);

        Livewire::test(Pos::class)
            ->set('customerLookup', substr($customer->code, 0, 8))
            ->assertSee('Karim Uddin')
            ->call('pickUser', $customer->id)
            ->assertSet('customerName', 'Karim Uddin')
            ->assertSet('customerCode', $customer->code);
    });

    it('says so when nothing matches, and forgets the ID once the email is edited', function () {
        Livewire::test(Pos::class)
            ->set('customerLookup', 'USR-NOSUCH99')
            ->call('findCustomer')
            ->assertHasErrors(['customerLookup']);

        $customer = User::factory()->create();

        Livewire::test(Pos::class)
            ->call('pickUser', $customer->id)
            ->assertSet('customerCode', $customer->code)
            ->set('customerEmail', 'someone.else@example.com')
            ->assertSet('customerCode', '');
    });
});

it('applies a quick percent discount, toggles it off, and clears all adjustments', function () {
    $product = Product::factory()->published()->create(['price' => 200, 'discount_price' => null, 'quantity' => 5]);

    Livewire::test(Pos::class)
        ->call('addProduct', $product->id)
        ->call('applyPercent', 10)
        ->assertSet('discountType', 'percent')
        ->assertSet('discount', '10')
        ->call('applyPercent', 10)
        ->assertSet('discount', '')
        ->call('applyPercent', 20)
        ->set('extraCharge', '5')
        ->set('coupon', 'X')
        ->call('clearAdjustments')
        ->assertSet('discount', '')
        ->assertSet('extraCharge', '')
        ->assertSet('coupon', '')
        ->assertSet('discountType', 'amount');
});

it('does not list or find digital products in the POS', function () {
    Product::factory()->published()->create(['name' => ['en' => 'Pos Ebook', 'bn' => ''], 'sku' => 'DIG-POS-1', 'product_type' => 'digital']);

    Livewire::test(Pos::class)
        ->assertDontSee('Pos Ebook')
        ->set('search', 'DIG-POS-1')
        ->call('addFirst')
        ->assertSet('cart', []);
});
