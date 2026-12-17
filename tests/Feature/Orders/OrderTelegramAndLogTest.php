<?php

use App\Jobs\SendOrderNotifications;
use App\Livewire\Admin\Orders\Index as AdminOrdersIndex;
use App\Livewire\Frontend\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderEmailService;
use App\Support\Cart;
use App\Support\Telegram;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function telegramOn(bool $credentials = true): void
{
    config(['services.telegram.bot_token' => $credentials ? 'T0KEN' : '', 'services.telegram.chat_id' => $credentials ? '123' : '']);
}

function orderWithItem(): Order
{
    $order = Order::factory()->create(['customer_name' => 'Jane', 'payment_method' => 'cod', 'payment_status' => 'pending']);
    OrderItem::factory()->for($order)->create(['item_name' => 'Widget', 'quantity' => 2]);

    return $order;
}

it('is off by default and cannot be switched on without a token and chat id', function () {
    Role::findOrCreate('admin', 'web');
    $this->actingAs(User::factory()->admin()->create());
    telegramOn(false);

    expect(Setting::orderTelegramEnabled())->toBeFalse();

    Livewire::test(AdminOrdersIndex::class)->assertSet('telegramEnabled', false)
        ->call('toggleTelegram')->assertSet('telegramEnabled', false);

    expect(Setting::get('order_telegram_enabled', '0'))->not->toBe('1');
});

it('can be switched on once the credentials are set', function () {
    Role::findOrCreate('admin', 'web');
    $this->actingAs(User::factory()->admin()->create());
    telegramOn();

    Livewire::test(AdminOrdersIndex::class)->call('toggleTelegram')->assertSet('telegramEnabled', true);

    expect(Setting::orderTelegramEnabled())->toBeTrue();
});

it('sends nothing to Telegram while off, and a message once on', function () {
    Http::fake();
    telegramOn();
    $order = orderWithItem();

    Telegram::notifyOrder($order);
    Http::assertNothingSent();

    Setting::set('order_telegram_enabled', '1');
    Telegram::notifyOrder($order);

    Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && str_contains($r['text'], $order->order_number) && str_contains($r['text'], 'Widget'));
});

it('stops sending if the credentials are removed later', function () {
    Http::fake();
    Setting::set('order_telegram_enabled', '1');
    telegramOn(false);

    Telegram::notifyOrder(orderWithItem());

    Http::assertNothingSent();
});

it('logs a wrong token and never breaks the notification job', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)]);
    Log::spy();
    telegramOn();
    Setting::set('order_telegram_enabled', '1');
    $order = orderWithItem();

    (new SendOrderNotifications($order->id))->handle(app(OrderEmailService::class));

    Log::shouldHaveReceived('warning')->withArgs(fn ($m, $c = []) => $m === 'Telegram rejected the message.' && ($c['status'] ?? null) === 401)->atLeast()->once();
});

it('keeps going when one channel throws', function () {
    Http::fake(fn () => throw new RuntimeException('network down'));
    Log::spy();
    telegramOn();
    Setting::set('order_telegram_enabled', '1');

    expect(fn () => (new SendOrderNotifications(orderWithItem()->id))->handle(app(OrderEmailService::class)))->not->toThrow(Throwable::class);
});

it('writes the placed order and its TrxID to the orders log', function () {
    $channel = Log::spy();
    Log::shouldReceive('channel')->with('orders')->andReturnSelf();
    PaymentGateway::create(['code' => 'manual_bkash', 'name' => 'bKash (Send Money)', 'is_enabled' => true, 'credentials' => ['account_number' => '017']]);
    $product = Product::factory()->published()->create(['quantity' => 5, 'price' => 100]);
    Page::create(['type' => 'product', 'product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'title' => $product->name, 'slug' => 'p-'.$product->id, 'status' => 'active']);
    Setting::set('site_theme', 'classic_ecommerce');
    Cart::add($product->id, 1);

    Livewire::test(Checkout::class)
        ->set('customer_name', 'Buyer')->set('customer_email', 'buyer@example.com')->set('customer_phone', '018')
        ->set('shipping_address', 'Dhaka')->set('payment_method', 'manual_bkash')
        ->set('payer_number', '019')->set('trx_id', 'abc123xyz')
        ->call('placeOrder');

    Log::shouldHaveReceived('info')->withArgs(fn ($m, $c = []) => $m === 'order.placed' && ($c['trx_id'] ?? null) === 'ABC123XYZ' && ($c['email'] ?? null) === 'buyer@example.com')->once();
});

it('logs why an order was rejected and shows a friendly error on an unexpected failure', function () {
    Log::spy();
    Log::shouldReceive('channel')->with('orders')->andReturnSelf();
    Setting::set('site_theme', 'classic_ecommerce');
    $product = Product::factory()->published()->create(['quantity' => 5, 'price' => 100, 'product_type' => 'digital']);
    Page::create(['type' => 'product', 'product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'title' => $product->name, 'slug' => 'p-'.$product->id, 'status' => 'active']);
    Cart::add($product->id, 1);

    // COD on a digital cart is refused by the server — and written down.
    Livewire::test(Checkout::class)
        ->set('customer_name', 'Buyer')->set('customer_email', 'b@example.com')->set('customer_phone', '018')
        ->set('shipping_address', 'Dhaka')->set('payment_method', 'cod')
        ->call('placeOrder')->assertHasErrors();

    Log::shouldHaveReceived('warning')->withArgs(fn ($m, $c = []) => in_array($m, ['checkout.invalid', 'order.rejected'], true))->atLeast()->once();
});
