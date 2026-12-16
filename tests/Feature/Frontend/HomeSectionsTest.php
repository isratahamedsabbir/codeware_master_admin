<?php

use App\Livewire\Admin\ThemeSettings\HomeSections as HomeSectionsComponent;
use App\Models\Setting;
use App\Models\User;
use App\Support\HomeSections;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\get;

function sectionKeys(string $theme): array
{
    return array_column(HomeSections::ordered($theme), 'key');
}

it('ships a sections.php whose partials exist, for every theme', function () {
    foreach (['classic_ecommerce', 'default', 'modern_ecommerce', 'news', 'portfolio'] as $theme) {
        expect(HomeSections::registry($theme))->not->toBeEmpty();

        foreach (HomeSections::registry($theme) as $key => $section) {
            expect(view()->exists(\App\Support\Themes::viewNamespace($theme).'::'.$section['view']))
                ->toBeTrue("{$theme}:{$key} points at a missing view");
        }
    }
});

it('starts in the theme default order with everything on', function () {
    expect(sectionKeys('portfolio'))->toBe(array_keys(HomeSections::registry('portfolio')))
        ->and(collect(HomeSections::ordered('portfolio'))->every(fn ($s) => $s['enabled']))->toBeTrue();
});

it('saves an order and hides a section, then tolerates unknown and missing keys', function () {
    HomeSections::save('news', ['category-sections', 'bogus', 'lead'], ['latest']);

    expect(sectionKeys('news'))->toBe(['category-sections', 'lead', 'latest'])
        ->and(collect(HomeSections::ordered('news'))->firstWhere('key', 'latest')['enabled'])->toBeFalse()
        ->and(HomeSections::views('news'))->toBe(['theme-news::partials._home-category-sections', 'theme-news::partials._home-lead']);

    HomeSections::reset('news');

    expect(sectionKeys('news'))->toBe(['lead', 'latest', 'category-sections']);
});

it('renders the home page sections in the saved order', function () {
    Setting::set('site_theme', 'default');
    \App\Support\ThemeSettings::merge('default', ['theme_default_intro_heading' => 'Intro Marker']);

    // Intro is the default first; the panels' sign-in buttons come after it.
    $html = get('/')->assertOk()->getContent();
    expect(strpos($html, 'Intro Marker'))->toBeLessThan(strpos($html, 'Admin'));

    HomeSections::save('default', ['panels', 'intro']);

    $html = get('/')->assertOk()->getContent();
    expect(strpos($html, 'Intro Marker'))->toBeGreaterThan(strpos($html, 'Admin'));

    HomeSections::save('default', ['panels', 'intro'], ['intro']);

    get('/')->assertOk()->assertDontSee('Intro Marker');
});

it('lets an admin drag, hide and reset sections from Page Settings', function () {
    Role::findOrCreate('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Livewire::actingAs($admin)->test(HomeSectionsComponent::class, ['theme' => 'news'])
        ->call('reorder', ['category-sections', 'latest', 'lead'])
        ->assertOk();

    expect(sectionKeys('news'))->toBe(['category-sections', 'latest', 'lead']);

    Livewire::actingAs($admin)->test(HomeSectionsComponent::class, ['theme' => 'news'])
        ->call('toggle', 'latest');

    expect(HomeSections::views('news'))->not->toContain('theme-news::partials._home-latest')
        ->and(sectionKeys('news'))->toBe(['category-sections', 'latest', 'lead']);

    Livewire::actingAs($admin)->test(HomeSectionsComponent::class, ['theme' => 'news'])
        ->call('resetOrder');

    expect(sectionKeys('news'))->toBe(['lead', 'latest', 'category-sections']);
});

it('refuses a visitor and a theme that is not installed', function () {
    Livewire::actingAs(User::factory()->create())->test(HomeSectionsComponent::class, ['theme' => 'news'])
        ->call('reorder', ['lead'])
        ->assertForbidden();

    Role::findOrCreate('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Livewire::actingAs($admin)->test(HomeSectionsComponent::class, ['theme' => '../storage'])
        ->call('reorder', ['x'])
        ->assertNotFound();
});

it('lists the sections on every theme settings screen', function (string $theme) {
    Role::findOrCreate('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $html = Livewire::actingAs($admin)->test(\App\Livewire\Admin\ThemeSettings\Edit::class, ['slug' => $theme])->html();

    expect($html)->toContain('Home page sections');

    foreach (HomeSections::registry($theme) as $key => $section) {
        expect($html)->toContain('data-section-key="'.$key.'"');
    }
})->with(['classic_ecommerce', 'default', 'modern_ecommerce', 'news', 'portfolio']);
