<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\PaymentMethods;
use Database\Seeders\DemoDigitalProductSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->product = Product::factory()->published()->create(['product_type' => 'digital']);
    Storage::disk('local')->put('digital-products/1/book.pdf', '%PDF-1.4 sample');
    Storage::disk('local')->put('digital-products/1/lesson.mp4', 'fake-video-bytes');
    $this->pdf = $this->product->files()->create(['path' => 'digital-products/1/book.pdf', 'name' => 'book.pdf', 'mime' => 'application/pdf', 'size' => 15]);
    $this->video = $this->product->files()->create(['path' => 'digital-products/1/lesson.mp4', 'name' => 'lesson.mp4', 'mime' => 'video/mp4', 'size' => 16]);
    $this->buyer = User::factory()->create();
});

function digitalOrderFor(User $user, Product $product, array $attrs = []): Order
{
    $order = Order::factory()->create(array_merge(['user_id' => $user->id, 'status' => 'pending', 'payment_status' => 'paid'], $attrs));
    OrderItem::factory()->for($order)->create(['product_id' => $product->id]);

    return $order;
}

it('lets a buyer download and view every file of a digital product they bought', function () {
    digitalOrderFor($this->buyer, $this->product);

    $this->actingAs($this->buyer)->get(route('downloads.file', [$this->product->id, $this->pdf->id]))
        ->assertOk()->assertDownload('book.pdf');

    $this->get(route('downloads.view', [$this->product->id, $this->video->id]))
        ->assertOk()->assertHeader('Content-Type', 'video/mp4');
});

it('shows the buyer their files on the account page and the order page', function (string $theme) {
    Setting::set('site_theme', $theme);
    $order = digitalOrderFor($this->buyer, $this->product);

    $this->actingAs($this->buyer)->get(route('account.dashboard'))
        ->assertOk()->assertSee('My downloads')->assertSee('lesson.mp4')->assertSee('book.pdf')->assertSee('Watch');

    $this->get(route('account.orders.show', $order->order_number))
        ->assertOk()->assertSee('lesson.mp4');
})->with(['classic_ecommerce', 'modern_ecommerce']);

it('refuses anyone who has not bought the product, and guests', function () {
    $this->actingAs($this->buyer)->get(route('downloads.file', [$this->product->id, $this->pdf->id]))->assertNotFound();
    $this->get(route('downloads.view', [$this->product->id, $this->video->id]))->assertNotFound();

    auth()->logout();
    $this->get(route('downloads.view', [$this->product->id, $this->video->id]))->assertRedirect();
});

it('refuses a file that belongs to a different product', function () {
    digitalOrderFor($this->buyer, $this->product);
    $other = Product::factory()->published()->create(['product_type' => 'digital']);
    Storage::disk('local')->put('digital-products/2/secret.pdf', 'secret');
    $secret = $other->files()->create(['path' => 'digital-products/2/secret.pdf', 'name' => 'secret.pdf', 'size' => 6]);

    // Bought product id + someone else's file id must not leak it.
    $this->actingAs($this->buyer)->get(route('downloads.file', [$this->product->id, $secret->id]))->assertNotFound();
    $this->get(route('downloads.file', [$other->id, $secret->id]))->assertNotFound();
});

it('refuses a cancelled, refunded, failed or still-unpaid order', function () {
    digitalOrderFor($this->buyer, $this->product, ['status' => 'cancelled']);
    digitalOrderFor($this->buyer, $this->product, ['payment_status' => 'refunded']);
    digitalOrderFor($this->buyer, $this->product, ['payment_status' => 'failed']);
    digitalOrderFor($this->buyer, $this->product, ['payment_status' => 'pending']);

    $this->actingAs($this->buyer)->get(route('downloads.file', [$this->product->id, $this->pdf->id]))->assertNotFound();
});

it('does not offer Cash on Delivery when the cart holds a digital product', function () {
    expect(PaymentMethods::availableFor(true))->not->toHaveKey(PaymentMethods::COD)
        ->and(PaymentMethods::availableFor(false))->toHaveKey(PaymentMethods::COD);
});

it('seeds digital products with real PDF/DOCX files and a demo purchase', function () {
    User::factory()->create(['email' => 'admin@admin.com']);

    $this->seed(DemoDigitalProductSeeder::class);
    $this->seed(DemoDigitalProductSeeder::class); // idempotent

    $digital = Product::where('sku', 'like', 'DIG-%')->with('files')->get();

    expect($digital)->toHaveCount(5)
        ->and($digital->sum(fn ($p) => $p->files->count()))->toBeGreaterThan(5);

    $digital->each(function (Product $p) {
        expect($p->isDigital())->toBeTrue()->and($p->hasDigitalFile())->toBeTrue();
        $p->files->each(fn ($f) => expect(Storage::disk('local')->exists($f->path))->toBeTrue());
    });

    $admin = User::where('email', 'admin@admin.com')->first();
    $first = $digital->sortBy('id')->first();
    $this->actingAs($admin)->get(route('downloads.file', [$first->id, $first->files->first()->id]))->assertOk();
});

it('shows a Digital products section on the home page', function (string $theme) {
    Setting::set('site_theme', $theme);
    $this->product->update(['name' => ['en' => 'Sample Ebook Title', 'bn' => '']]);
    // A real product always has its paired Page (that is where its URL lives).
    Page::create(['type' => 'product', 'product_id' => $this->product->id, 'user_id' => User::factory()->create()->id, 'title' => $this->product->name, 'slug' => 'sample-ebook', 'status' => 'active']);

    $this->get('/')->assertOk()->assertSee('Digital products')->assertSee('Sample Ebook Title');
})->with(['classic_ecommerce', 'modern_ecommerce']);

it('hides the Digital products section when there are none', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Product::query()->update(['status' => 'inactive']);

    $this->get('/')->assertOk()->assertDontSee('Digital products');
});
