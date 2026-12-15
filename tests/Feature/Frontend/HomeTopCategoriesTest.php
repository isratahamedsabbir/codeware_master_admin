<?php

use App\Models\Page;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Models\User;

use function Pest\Laravel\get;

it('lists the featured categories under Top categories on the home page', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Page::factory()->published()->create(['title' => ['en' => 'Home', 'bn' => ''], 'slug' => 'home']);

    $category = ProductCategory::factory()->create([
        'name' => ['en' => 'Sweeteners', 'bn' => ''], 'featured' => true, 'status' => 'active',
    ]);
    pairPageFor($category, 'product_category', 'sweeteners', User::factory()->create()->id);

    get('/')->assertOk()->assertSee('Top categories')->assertSee('Sweeteners');
});
