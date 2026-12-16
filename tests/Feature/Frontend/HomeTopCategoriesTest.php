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
        'name' => ['en' => 'Sweeteners', 'bn' => ''], 'top_category' => true, 'featured' => false, 'status' => 'active',
    ]);
    pairPageFor($category, 'product_category', 'sweeteners', User::factory()->create()->id);

    get('/')->assertOk()->assertSee('Top categories')->assertSee('Sweeteners');
});

it('keeps Top categories and Featured categories separate, with every featured category as a product row after New arrivals and the advertisement', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Page::factory()->published()->create(['title' => ['en' => 'Home', 'bn' => ''], 'slug' => 'home']);
    $user = User::factory()->create();

    $make = function (string $name, string $slug, array $flags) use ($user) {
        $category = ProductCategory::factory()->create(['name' => ['en' => $name, 'bn' => ''], 'status' => 'active'] + $flags);
        pairPageFor($category, 'product_category', $slug, $user->id);
        $product = \App\Models\Product::factory()->published()->create(['name' => ['en' => "$name Item", 'bn' => ''], 'sort_order' => 0]);
        pairPageFor($product, 'product', $slug.'-item', $user->id);
        $product->categories()->attach($category);

        return $category;
    };

    $make('Topcat', 'topcat', ['top_category' => true, 'featured' => false]);
    $make('Rowcat One', 'rowcat-one', ['top_category' => false, 'featured' => true]);
    $make('Rowcat Two', 'rowcat-two', ['top_category' => false, 'featured' => true]);
    $make('Rowcat Three', 'rowcat-three', ['top_category' => false, 'featured' => true]);

    $main = (string) str(get('/')->assertOk()->getContent())->after('<main');

    // Top categories: only the flagged one, as a picture card.
    $top = (string) str($main)->after('Top categories')->before('</section>');
    expect($top)->toContain('Topcat')->not->toContain('Rowcat');

    // Featured categories: all of them get a row of their products, after New arrivals.
    $rows = (string) str($main)->after('New arrivals');
    expect($rows)->toContain('Rowcat One Item')->toContain('Rowcat Two Item')->toContain('Rowcat Three Item')
        ->and($rows)->not->toContain('<h2 class="truncate text-xl font-bold tracking-tight text-sf-text capitalize md:text-2xl">Topcat');
});

it('places a new theme section after its predecessor in a saved order', function () {
    \App\Support\HomeSections::save('classic_ecommerce', ['hero', 'top-categories', 'product-sections', 'category-sections', 'brands', 'cms-sections']);
    // Pretend the owner's saved order predates the advertisement section.
    \App\Support\ThemeSettings::merge('classic_ecommerce', [
        'theme_classic_ecommerce_home_sections' => array_map(fn ($k) => ['key' => $k, 'enabled' => true], ['hero', 'top-categories', 'product-sections', 'category-sections', 'brands', 'cms-sections']),
    ]);

    expect(array_column(\App\Support\HomeSections::ordered('classic_ecommerce'), 'key'))
        ->toBe(['hero', 'top-categories', 'product-sections', 'advertisement', 'category-sections', 'brands', 'cms-sections']);
});
