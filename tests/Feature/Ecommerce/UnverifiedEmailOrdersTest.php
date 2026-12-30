<?php

use App\Livewire\Frontend\Account\Profile;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use App\Services\OrderPlacement;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
| Anyone can register with, or switch to, an email that isn't theirs. Orders are
| matched to accounts by email, so the match only counts once the email is proven.
*/

beforeEach(function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Notification::fake();
    Mail::fake();
});

it('hides orders that only match by email until the address is verified', function () {
    $user = User::factory()->unverified()->create(['email' => 'jane@example.com']);
    $guestOrder = Order::factory()->create(['user_id' => null, 'customer_email' => 'jane@example.com']);
    $ownOrder = Order::factory()->create(['user_id' => $user->id, 'customer_email' => 'jane@example.com']);

    $this->actingAs($user)->get(route('account.orders'))
        ->assertOk()
        ->assertSee('verify-email-notice', false)
        ->assertSee($ownOrder->order_number)
        ->assertDontSee($guestOrder->order_number);

    $this->get(route('account.orders.show', $guestOrder->order_number))->assertNotFound();

    $user->markEmailAsVerified();

    $this->get(route('account.orders'))
        ->assertDontSee('verify-email-notice', false)
        ->assertSee($guestOrder->order_number);

    expect($guestOrder->fresh()->user_id)->toBe($user->id);
});

it('does not hand a guest order to an unverified account holding the email', function () {
    $squatter = User::factory()->unverified()->create(['email' => 'jane@example.com']);
    $product = Product::factory()->published()->create(['price' => 100]);

    $order = app(OrderPlacement::class)->placeProducts([['product_id' => $product->id, 'quantity' => 1]], [
        'customer_name' => 'Jane',
        'customer_email' => 'jane@example.com',
        'customer_phone' => '01712345678',
        'shipping_address' => 'Dhaka',
        'payment_method' => 'cod',
    ]);

    expect($order->user_id)->toBeNull()
        ->and($order->belongsToCustomer($squatter))->toBeFalse();
});

it('emails a verification link on sign-up', function () {
    $this->post(route('register.store'), [
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    Notification::assertSentToTimes(User::where('email', 'jane@example.com')->sole(), QueuedVerifyEmail::class, 1);
});

it('sends a browser opening the link to the storefront', function () {
    $user = User::factory()->unverified()->create();
    $url = (new VerifyEmail)->toMail($user)->actionUrl;

    $this->get($url, ['Accept' => 'text/html'])
        ->assertRedirect(rtrim(config('app.url'), '/').route('account.dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('takes the current password to change the storefront account email', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);
    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('email', 'new@example.com')
        ->call('save')
        ->assertHasErrors('current_password')
        ->set('current_password', 'password')
        ->call('save')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->email)->toBe('new@example.com')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

it('saves a new name without asking for the password', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Profile::class)->set('name', 'New Name')->call('save')->assertHasNoErrors();

    expect($user->fresh()->name)->toBe('New Name');
});
