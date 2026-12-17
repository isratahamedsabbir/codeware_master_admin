<?php

use App\Livewire\Admin\Bookings\Index as BookingsIndex;
use App\Livewire\Admin\Services\Index as ServicesIndex;
use App\Livewire\Frontend\BookService;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

it('generates a PRD code for products on creation', function () {
    $product = Product::factory()->create();

    expect($product->code)->toStartWith('PRD-')
        ->and($product->code)->toHaveLength(12)
        ->and((string) $product->code)->toMatch('/^PRD-[A-Z0-9]{8}$/');
});

it('generates a USR code for users on creation', function () {
    $user = User::factory()->create();

    expect($user->code)->toStartWith('USR-')
        ->and($user->code)->toHaveLength(12)
        ->and((string) $user->code)->toMatch('/^USR-[A-Z0-9]{8}$/');
});

it('generates an ORD code for orders on creation', function () {
    $order = Order::factory()->create();

    expect($order->order_number)->toStartWith('ORD-')
        ->and($order->order_number)->toHaveLength(12)
        ->and((string) $order->order_number)->toMatch('/^ORD-[A-Z0-9]{8}$/');
});

it('generates a distinct code for every record', function () {
    $codes = collect()
        ->push(Product::factory()->create()->code)
        ->push(Product::factory()->create()->code)
        ->push(User::factory()->create()->code)
        ->push(User::factory()->create()->code)
        ->push(Order::factory()->create()->order_number)
        ->push(Order::factory()->create()->order_number);

    expect($codes->unique()->count())->toBe(6);
});

it('never overwrites an existing code', function () {
    $product = Product::factory()->create(['code' => 'PRD-CUSTOM123']);
    $user = User::factory()->create(['code' => 'USR-CUSTOM123']);
    $order = Order::factory()->create(['order_number' => 'ORD-CUSTOM123']);

    expect($product->code)->toBe('PRD-CUSTOM123')
        ->and($user->code)->toBe('USR-CUSTOM123')
        ->and($order->order_number)->toBe('ORD-CUSTOM123');
});

function bookingFor(Service $service, string $name): Booking
{
    return Booking::create(['service_id' => $service->id, 'full_name' => $name, 'email' => 'visitor@example.com']);
}

it('generates SRV and BKG codes for services and bookings on creation', function () {
    $service = Service::factory()->create();
    $booking = bookingFor($service, 'Visitor');

    expect((string) $service->code)->toMatch('/^SRV-[A-Z0-9]{8}$/')
        ->and((string) $booking->code)->toMatch('/^BKG-[A-Z0-9]{8}$/');
});

it('shows and finds services and bookings by code in the admin lists', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    [$wanted, $other] = Service::factory()->count(2)->create();
    $booking = bookingFor($wanted, 'Wanted');
    $otherBooking = bookingFor($other, 'Other');

    Livewire::test(ServicesIndex::class)->set('search', $wanted->code)
        ->assertSee($wanted->code)->assertDontSee($other->code);

    Livewire::test(BookingsIndex::class)->set('search', $booking->code)
        ->assertSee($booking->code)->assertDontSee($otherBooking->code);
});

it('shows the visitor their booking code after a request is sent', function () {
    $service = Service::factory()->create(['status' => 'active']);

    $component = Livewire::test(BookService::class, ['serviceId' => $service->id])
        ->set('fullName', 'Visitor')
        ->set('email', 'visitor@example.com')
        ->call('book')
        ->assertHasNoErrors();

    $component->assertSee(Booking::sole()->code);
});

it('exposes product and service codes in the public API and looks records up by them', function () {
    $product = Product::factory()->create(['status' => 'active']);
    $service = Service::factory()->create(['status' => 'active']);

    $this->getJson('/api/v1/products')->assertOk()->assertJsonPath('data.0.code', $product->code);
    $this->getJson("/api/v1/products/{$product->code}")->assertOk()->assertJsonPath('data.id', $product->id);

    $this->getJson('/api/v1/services')->assertOk()->assertJsonPath('data.0.code', $service->code);
    $this->getJson("/api/v1/services/{$service->code}")->assertOk()->assertJsonPath('data.id', $service->id);
});

it('does not serve an inactive product or service by code', function () {
    $product = Product::factory()->create(['status' => 'inactive']);
    $service = Service::factory()->create(['status' => 'inactive']);

    $this->getJson("/api/v1/products/{$product->code}")->assertNotFound();
    $this->getJson("/api/v1/services/{$service->code}")->assertNotFound();
});
