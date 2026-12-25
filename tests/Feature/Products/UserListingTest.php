<?php

use App\Livewire\Frontend\Account\ListingForm;
use App\Models\Country;
use App\Models\District;
use App\Models\Division;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function listingDistrict(): District
{
    $country = Country::create(['name' => 'Bangladesh']);
    $division = Division::create(['country_id' => $country->id, 'name' => 'Dhaka']);

    return District::create(['division_id' => $division->id, 'name' => 'Gazipur']);
}

it('lets a customer submit a used product that waits for approval', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $district = listingDistrict();

    Livewire::actingAs($user)->test(ListingForm::class)
        ->set('name', 'Old bike')
        ->set('details', 'Works fine')
        ->set('product_condition', 'used')
        ->set('district_id', (string) $district->id)
        ->set('address', 'House 1, Road 2')
        ->set('thumb', UploadedFile::fake()->image('t.jpg'))
        ->set('newImages', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('account.listings'));

    $product = Product::listings()->firstOrFail();
    expect($product->status)->toBe('pending')
        ->and($product->product_condition)->toBe('used')
        ->and($product->quantity)->toBeNull()
        ->and($product->created_by)->toBe($user->id)
        ->and($product->district_id)->toBe($district->id)
        ->and($product->gallery)->toHaveCount(2)
        ->and($product->featured_image)->not->toBeNull()
        ->and(Product::active()->count())->toBe(0);
});

it('requires the listing fields', function () {
    Livewire::actingAs(User::factory()->create())->test(ListingForm::class)
        ->call('save')
        ->assertHasErrors(['name', 'details', 'district_id', 'address', 'thumb']);
});

it('keeps guests out of the products pages', function () {
    Setting::set('site_theme', 'classic_ecommerce');

    $this->get('/account/products')->assertRedirect(route('login'));
});
