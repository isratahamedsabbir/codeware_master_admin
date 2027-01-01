<?php

use App\Livewire\Admin\ThemeSettings\Index;
use App\Models\Coupon;
use App\Models\Language;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Popup;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Request;
use Livewire\Livewire;

beforeEach(function () {
    Setting::set('popup_enabled', '1');
    Setting::set('popup_title', 'Big news');
    Setting::set('site_theme', 'company');
});

function popupAt(string $path = '/', array $query = []): ?array
{
    return Popup::forRequest(Request::create($path, 'GET', $query));
}

it('is on the home page of every theme that has one', function (string $theme) {
    Setting::set('site_theme', $theme);

    $this->get('/')->assertOk()->assertSee('data-popup=', false)->assertSee('Big news');

    Setting::set('popup_enabled', '0');
    $this->get('/')->assertOk()->assertDontSee('data-popup=', false);
})->with(['company', 'classic_ecommerce', 'modern_ecommerce', 'news', 'portfolio', 'video']);

it('follows its schedule in the site timezone', function () {
    Setting::set('timezone', 'Asia/Dhaka');
    Setting::set('popup_starts_at', '2030-01-10T10:00');
    Setting::set('popup_ends_at', '2030-01-11T10:00');

    $this->travelTo('2030-01-10 03:59:00');
    expect(popupAt())->toBeNull()->and(Popup::status()['state'])->toBe('scheduled');

    $this->travelTo('2030-01-10 04:01:00');
    expect(popupAt())->not->toBeNull();

    $this->travelTo('2030-01-11 04:01:00');
    expect(popupAt())->toBeNull()->and(Popup::status()['state'])->toBe('ended');
});

it('hands out a real coupon and stops when the coupon stops working', function () {
    $coupon = Coupon::factory()->create(['code' => 'EID25', 'type' => 'percentage', 'value' => 25, 'min_order_amount' => null, 'max_uses' => 5, 'used_count' => 0, 'expires_at' => null]);
    Setting::set('popup_type', 'coupon');

    expect(popupAt())->toBeNull();

    Setting::set('popup_coupon', 'EID25');
    expect(popupAt())->code->toBe('EID25')->offer->toBe('25% off');

    $coupon->update(['used_count' => 5]);
    expect(popupAt())->toBeNull()->and(Popup::status()['message'])->toContain('used up');

    $coupon->update(['used_count' => 0, 'expires_at' => now()->subDay()]);
    expect(popupAt())->toBeNull();

    $coupon->delete();
    expect(popupAt())->toBeNull();
});

it('keeps to the chosen pages', function () {
    Setting::set('popup_pages', 'home');
    expect(popupAt('/'))->not->toBeNull()->and(popupAt('/blog'))->toBeNull();

    Setting::set('popup_page_paths', "/blog\nhttps://example.com/products/*");
    Setting::set('popup_pages', 'only');
    expect(popupAt('/blog'))->not->toBeNull()
        ->and(popupAt('/products/shirt'))->not->toBeNull()
        ->and(popupAt('/'))->toBeNull()
        ->and(popupAt('/', ['popup_preview' => '1']))->not->toBeNull();

    Setting::set('popup_pages', 'except');
    expect(popupAt('/blog'))->toBeNull()->and(popupAt('/'))->not->toBeNull();
});

it('keeps to the chosen visitors', function () {
    Setting::set('popup_audience', 'customers');
    expect(popupAt())->toBeNull();

    $this->actingAs(User::factory()->create());
    expect(popupAt())->not->toBeNull();

    Setting::set('popup_audience', 'guests');
    expect(popupAt())->toBeNull();
});

it('hides a button that would lead to a missing page or run a script', function () {
    Setting::set('popup_button_label', 'Go');

    Setting::set('popup_button_url', '/shop');
    expect(Popup::card()['buttonLabel'])->toBe('');

    Setting::set('popup_button_url', 'javascript:alert(1)');
    expect(Popup::card()['buttonLabel'])->toBe('');

    Setting::set('popup_button_url', '/blog');
    expect(Popup::card()['buttonLabel'])->toBe('Go');
});

it('speaks the visitor language and falls back to the primary one', function () {
    Language::query()->delete();
    Language::create(['code' => 'en', 'name' => 'English', 'is_default' => true, 'is_active' => true]);
    Language::create(['code' => 'bn', 'name' => 'Bengali', 'is_default' => false, 'is_active' => true]);
    Setting::set('popup_description', 'Read on');
    Setting::set('popup_title_bn', 'বড় খবর');

    app()->setLocale('bn');

    expect(Popup::card())->title->toBe('বড় খবর')->description->toBe('Read on');
});

it('collects an email and only then reveals the coupon', function () {
    Coupon::factory()->create(['code' => 'THANKS5', 'max_uses' => null, 'expires_at' => null]);
    Setting::set('popup_type', 'newsletter');
    Setting::set('popup_coupon', 'THANKS5');

    $this->get('/')->assertOk()->assertSee('data-popup-form', false)->assertDontSee('THANKS5');

    $this->postJson(route('popup.subscribe'), ['email' => 'nope'])->assertUnprocessable();
    $this->postJson(route('popup.subscribe'), ['email' => 'a@example.com'])->assertOk()->assertJson(['code' => 'THANKS5']);
    $this->postJson(route('popup.subscribe'), ['email' => 'a@example.com'])->assertOk();

    expect(Subscriber::where('email', 'a@example.com')->where('status', 'subscribed')->count())->toBe(1);

    Setting::set('popup_enabled', '0');
    $this->postJson(route('popup.subscribe'), ['email' => 'b@example.com'])->assertNotFound();
});

it('saves each admin field as it changes and refuses a bad one', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    $admin = Livewire::test(Index::class);

    $admin->assertSet('settings.popup_frequency', 'once')
        ->set('settings.popup_layout', 'corner')
        ->set('settings.popup_button_url', 'javascript:alert(1)')->assertHasErrors('settings.popup_button_url')
        ->set('settings.popup_layout', 'huge')->assertHasErrors('settings.popup_layout')
        ->set('settings.popup_starts_at', '2030-01-10T10:00')
        ->set('settings.popup_ends_at', '2030-01-09T10:00')->assertHasErrors('settings.popup_ends_at')
        ->set('settings.popup_enabled', false)
        ->assertSee('Visitors do not see it');

    expect(Setting::get('popup_layout'))->toBe('corner')
        ->and(Setting::get('popup_button_url'))->toBeNull()
        ->and(Setting::get('popup_ends_at'))->toBeEmpty()
        ->and(Setting::get('popup_enabled'))->toBe('0');
});
