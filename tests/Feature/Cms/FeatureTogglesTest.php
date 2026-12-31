<?php

use App\Livewire\Admin\Advance\ImageEditor;
use App\Livewire\Admin\DeveloperGuide;
use App\Livewire\Admin\Features\Index as FeaturesIndex;
use App\Livewire\Admin\Menu\Index;
use App\Models\Feature;
use App\Models\Language;
use App\Models\MediaLibrary;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\Features;
use App\Support\Mfa;
use Database\Seeders\AdminMenuSeeder;
use Database\Seeders\FeatureSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function disableFeature(string $key): void
{
    Feature::updateOrCreate(['key' => $key], ['label' => Features::ALL[$key], 'is_enabled' => false]);
}

it('treats every feature as enabled by default when no feature row exists', function () {
    expect(Feature::query()->exists())->toBeFalse();

    foreach (array_keys(Features::ALL) as $key) {
        expect(Features::enabled($key))->toBeTrue();
    }
});

it('disables a feature once its row is turned off', function () {
    disableFeature('blog');

    expect(Features::enabled('blog'))->toBeFalse()
        ->and(Features::enabled('products'))->toBeTrue();
});

it('blocks the routes of a disabled feature with a 404, leaving other features reachable', function () {
    disableFeature('blog');

    $this->get(route('admin.posts'))->assertNotFound();

    $this->get(route('admin.products'))->assertOk();
});

it('blocks categories when its own feature is off, leaving tags, blog, and products reachable', function () {
    disableFeature('categories');

    $this->get(route('admin.categories'))->assertNotFound();

    $this->get(route('admin.tags'))->assertOk();
    $this->get(route('admin.posts'))->assertOk();
    $this->get(route('admin.products'))->assertOk();
});

it('blocks tags when its own feature is off, leaving categories, blog, and products reachable', function () {
    disableFeature('tags');

    $this->get(route('admin.tags'))->assertNotFound();

    $this->get(route('admin.categories'))->assertOk();
    $this->get(route('admin.posts'))->assertOk();
    $this->get(route('admin.products'))->assertOk();
});

it('takes the child features with it when Types (their parent) is off, leaving blog and products reachable', function () {
    disableFeature('types');

    $this->get(route('admin.types'))->assertNotFound();
    $this->get(route('admin.types.create'))->assertNotFound();

    $this->get(route('admin.categories'))->assertNotFound();
    $this->get(route('admin.tags'))->assertNotFound();
    $this->get(route('admin.product-brands'))->assertNotFound();

    $this->get(route('admin.posts'))->assertOk();
    $this->get(route('admin.products'))->assertOk();
});

it('restores a child exactly as it was left once its parent is switched back on', function () {
    disableFeature('tags');
    disableFeature('types');

    expect(Features::enabled('categories'))->toBeFalse();

    Feature::updateOrCreate(['key' => 'types'], ['label' => Features::ALL['types'], 'is_enabled' => true]);

    expect(Features::enabled('categories'))->toBeTrue()
        ->and(Features::enabled('tags'))->toBeFalse();
});

it('hides the Types link and its children from the live sidebar once Types is off', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertSeeHtml(route('admin.types'))
        ->assertSeeHtml(route('admin.categories'));

    disableFeature('types');

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertDontSeeHtml(route('admin.types'))
        ->assertDontSeeHtml(route('admin.categories'))
        ->assertDontSeeHtml(route('admin.tags'));
});

it('hides only the Categories link from the live sidebar once its feature is off, leaving Tags reachable', function () {
    $this->seed(AdminMenuSeeder::class);

    // Asserting the link's href rather than the "Categories" label — the dashboard's
    // own stats widget embeds a `totalCategories` key in its Livewire snapshot JSON,
    // which would make a plain assertSee('Categories') a false positive either way.
    $this->get(route('admin.dashboard'))->assertOk()
        ->assertSeeHtml(route('admin.categories'))
        ->assertSee('Tags');

    disableFeature('categories');

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertDontSeeHtml(route('admin.categories'))
        ->assertSee('Tags');
});

it('hides only the Tags link from the live sidebar once its feature is off, leaving Categories reachable', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Categories')->assertSee('Tags');

    disableFeature('tags');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Tags')->assertSee('Categories');
});

it('blocks chat, pages, media library, and file manager routes when their feature is off', function () {
    disableFeature('chat');
    disableFeature('pages');
    disableFeature('media-library');
    disableFeature('file-manager');

    $this->get(route('admin.chat'))->assertNotFound();
    $this->get(route('admin.pages'))->assertNotFound();
    $this->get(route('admin.media-library'))->assertNotFound();
    $this->get(route('admin.file-manager'))->assertNotFound();
});

it('blocks the discounts routes when their feature is off', function () {
    disableFeature('discounts');

    $this->get(route('admin.discounts'))->assertNotFound();
    $this->get(route('admin.discounts.create'))->assertNotFound();

    $this->get(route('admin.products'))->assertOk();
});

it('hides the Discounts link from the live sidebar once its feature is off', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Discounts');

    disableFeature('discounts');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Discounts');
});

it('blocks localization, menu, contacts, and email templates routes when their feature is off', function () {
    disableFeature('localization');
    disableFeature('menu');
    disableFeature('contacts');
    disableFeature('email-templates');

    $this->get(route('admin.languages'))->assertNotFound();
    $this->get(route('admin.translations'))->assertNotFound();
    $this->get(route('admin.menu'))->assertNotFound();
    $this->get(route('admin.contacts'))->assertNotFound();
    $this->get(route('admin.email-templates'))->assertNotFound();

    // Settings itself is core — stays reachable even though Email Templates (in the
    // same route group) is gated separately.
    $this->get(route('admin.settings'))->assertOk();
});

it('blocks the services route when its feature is off, leaving products reachable', function () {
    disableFeature('services');

    $this->get(route('admin.services'))->assertNotFound();

    $this->get(route('admin.products'))->assertOk();
});

it('hides the Services link from the live sidebar once its feature is off', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('href="'.route('admin.services').'"', false);

    disableFeature('services');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('href="'.route('admin.services').'"', false);
});

it('blocks the bookings route when its own feature is off, leaving services reachable', function () {
    disableFeature('bookings');

    $this->get(route('admin.bookings'))->assertNotFound();

    $this->get(route('admin.services'))->assertOk();
});

it('takes bookings down with services', function () {
    disableFeature('services');

    $this->get(route('admin.bookings'))->assertNotFound();
});

it('blocks the comments route when its feature is off, leaving contacts reachable', function () {
    disableFeature('comments');

    $this->get(route('admin.comments'))->assertNotFound();

    $this->get(route('admin.contacts'))->assertOk();
});

it('hides the Comments link from the live sidebar once its feature is off', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Comments');

    disableFeature('comments');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Comments');
});

it('hides a disabled feature\'s items from the live sidebar but shows them when enabled', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Products');

    disableFeature('products');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Attributes');
});

it('excludes a disabled feature\'s items from MenuItem::menuForCurrentUser', function () {
    $this->seed(AdminMenuSeeder::class);

    disableFeature('chat');

    $labels = MenuItem::menuForCurrentUser()
        ->flatMap(fn ($item) => $item->is_group ? $item->children->pluck('label') : collect([$item->label]))
        ->all();

    expect($labels)->not->toContain('Chat')
        ->and($labels)->toContain('Products', 'Posts');
});

it('excludes every products-feature menu item and its child features, leaving Brands (a child of Types) reachable', function () {
    $this->seed(AdminMenuSeeder::class);

    disableFeature('products');

    $labels = MenuItem::menuForCurrentUser()
        ->flatMap(fn ($item) => $item->is_group ? $item->children->pluck('label') : collect([$item->label]))
        ->all();

    expect($labels)->not->toContain('Attributes', 'Dealers', 'Products', 'Discounts', 'Flash Deals')
        ->and($labels)->toContain('Brands');
});

it('hides a disabled feature\'s group from the menu management screen, leaving Brands (a child of Types) reachable', function () {
    $this->seed(AdminMenuSeeder::class);

    // Groups arrive folded; open them all so their links are on the page.
    $groups = MenuItem::query()->where('is_group', true)->pluck('id')->all();

    Livewire::test(Index::class)
        ->set('expandedGroups', $groups)
        ->assertSee('Products')
        ->assertSee('Attributes');

    disableFeature('products');

    // Groups arrive folded; open them all so their links are on the page.
    $groups = MenuItem::query()->where('is_group', true)->pluck('id')->all();

    Livewire::test(Index::class)
        ->set('expandedGroups', $groups)
        ->assertDontSee('Attributes')
        ->assertDontSee('Dealers')
        ->assertSee('Brands');
});

it('blocks the brands routes when their feature is off, leaving products reachable', function () {
    disableFeature('brands');

    $this->get(route('admin.product-brands'))->assertNotFound();
    $this->get(route('admin.product-brands.create'))->assertNotFound();

    $this->get(route('admin.products'))->assertOk();
});

it('hides the Brands link from the live sidebar once its feature is off, leaving Products reachable', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Brands');

    disableFeature('brands');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Brands')->assertSee('Products');
});

it('blocks roles, permissions, and users routes when access-control is off, leaving settings reachable', function () {
    disableFeature('access-control');

    $this->get(route('admin.roles'))->assertNotFound();
    $this->get(route('admin.permissions'))->assertNotFound();
    $this->get(route('admin.users'))->assertNotFound();

    $this->get(route('admin.settings'))->assertOk();
});

it('hides the Access Control group from the live sidebar once its feature is off', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Access Control');

    // Dealers lives in this group but is still gated by the "products" feature
    // (see AdminMenuSeeder), not "access-control" — so the group only empties
    // out, and hides, once both are off.
    disableFeature('access-control');
    disableFeature('products');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Access Control');
});

it('blocks the env route when its feature is off, leaving settings reachable', function () {
    disableFeature('env');

    $this->get(route('admin.env'))->assertNotFound();

    $this->get(route('admin.settings'))->assertOk();
});

it('keeps Developer Tools out of the sidebar by default while the page stays reachable', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Developer Tools');

    $this->get(route('admin.env'))->assertOk();
});

it('hides the Env link from the live sidebar once its feature is off', function () {
    $this->seed(AdminMenuSeeder::class);

    MenuItem::where('route_name', 'admin.env')->firstOrFail()->update(['is_active' => true]);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Developer Tools');

    disableFeature('env');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Developer Tools');
});

it('blocks the audit log route when its feature is off, leaving settings reachable', function () {
    disableFeature('audit-log');

    $this->get(route('admin.history'))->assertNotFound();

    $this->get(route('admin.settings'))->assertOk();
});

it('hides the Audit Log link from the live sidebar once its feature is off', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Audit Log');

    disableFeature('audit-log');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Audit Log');
});

it('blocks location routes when their feature is off, leaving settings reachable', function () {
    disableFeature('location');

    $this->get(route('admin.countries'))->assertNotFound();
    $this->get(route('admin.divisions'))->assertNotFound();
    $this->get(route('admin.districts'))->assertNotFound();
    $this->get(route('admin.upazilas'))->assertNotFound();

    $this->get(route('admin.settings'))->assertOk();
});

it('hides the Location group from the live sidebar once its feature is off', function () {
    $this->seed(AdminMenuSeeder::class);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Countries');

    disableFeature('location');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Countries');
});

it('hides the CMS row action on the Pages list once the cms feature is off', function () {
    // The CMS action is a developer tool.
    app()->instance('env', 'developer');

    $page = Page::factory()->create();

    Livewire::test(App\Livewire\Admin\Pages\Index::class)
        ->assertSeeHtml(route('admin.cms', ['pageId' => $page->id]));

    disableFeature('cms');

    Livewire::test(App\Livewire\Admin\Pages\Index::class)
        ->assertDontSeeHtml(route('admin.cms', ['pageId' => $page->id]));
});

it('shows the shop and language toggles, and offers Additional Data, while their features are on', function () {
    Livewire::test(App\Livewire\Admin\Settings\Index::class)
        ->assertSee('Shop Toggle')
        ->assertSee('Language Switcher');

    // The Additional Data switches sit on the product and post forms.
    expect(Features::settingAvailable('additional_data_products_enabled'))->toBeTrue()
        ->and(Features::settingAvailable('additional_data_posts_enabled'))->toBeTrue();
});

it('hides the product-related Settings toggles once the products feature is off, leaving the blog and language ones', function () {
    disableFeature('products');

    Livewire::test(App\Livewire\Admin\Settings\Index::class)
        ->assertDontSee('Shop Toggle')
        ->assertSee('Language Switcher');

    expect(Features::settingAvailable('additional_data_products_enabled'))->toBeFalse()
        ->and(Features::settingAvailable('additional_data_posts_enabled'))->toBeTrue();
});

it('hides the blog-related Settings toggle once the blog feature is off, leaving the product and language ones', function () {
    disableFeature('blog');

    Livewire::test(App\Livewire\Admin\Settings\Index::class)
        ->assertSee('Shop Toggle')
        ->assertSee('Language Switcher');

    expect(Features::settingAvailable('additional_data_products_enabled'))->toBeTrue()
        ->and(Features::settingAvailable('additional_data_posts_enabled'))->toBeFalse();
});

it('hides the language-related Settings toggle once the localization feature is off, leaving the product and blog ones', function () {
    disableFeature('localization');

    Livewire::test(App\Livewire\Admin\Settings\Index::class)
        ->assertDontSee('Language Switcher')
        ->assertSee('Shop Toggle');

    expect(Features::settingAvailable('additional_data_products_enabled'))->toBeTrue()
        ->and(Features::settingAvailable('additional_data_posts_enabled'))->toBeTrue();
});

it('keeps a hidden toggle out of the way without discarding the value behind it', function () {
    Setting::set('shop_toggle_enabled', '1');
    disableFeature('products');

    Livewire::test(App\Livewire\Admin\Settings\Index::class)
        ->assertDontSee('Shop Toggle')
        ->call('save')
        ->assertHasNoErrors();

    // Re-enabling the feature brings the toggle back exactly as it was left —
    // hiding a control must not silently reset it.
    expect((bool) Setting::get('shop_toggle_enabled'))->toBeTrue();

    Feature::updateOrCreate(['key' => 'products'], ['label' => Features::ALL['products'], 'is_enabled' => true]);

    Livewire::test(App\Livewire\Admin\Settings\Index::class)->assertSee('Shop Toggle');
});

it('drops the shop toggle and language switcher from the admin header once their features are off', function () {
    // Both toggles are on, and the switcher needs a second active language
    // before it renders anything at all.
    Setting::set('shop_toggle_enabled', '1');
    Setting::set('language_switcher_enabled', '1');
    Language::create(['code' => 'en', 'name' => 'English', 'is_active' => true, 'is_default' => true]);
    Language::create(['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Shop On')
        ->assertSee('Change language', false);

    disableFeature('products');
    disableFeature('localization');

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertDontSee('Shop On')
        ->assertDontSee('Change language', false);
});

it('leaves the header widgets that belong to no feature alone when features are off', function () {
    disableFeature('products');
    disableFeature('blog');
    disableFeature('localization');

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Sticky Note', false)
        ->assertSee('Calculator', false);
});

it('documents the settings and header gating in the developer guide', function () {
    // The "adding a feature" recipe is what a developer follows next, so the
    // fourth step has to name the map the toggle cards and header widgets read.
    $guide = Livewire::test(DeveloperGuide::class)->html();

    expect($guide)
        ->toContain('Features::SETTING_FEATURES')
        ->toContain('Features::settingAvailable');
});

it('drops the shop toggle from the admin header once products is off, leaving the switcher', function () {
    Setting::set('shop_toggle_enabled', '1');
    Setting::set('language_switcher_enabled', '1');
    Language::create(['code' => 'en', 'name' => 'English', 'is_active' => true, 'is_default' => true]);
    Language::create(['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);

    disableFeature('products');

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertDontSee('Shop On')
        ->assertSee('Change language', false);
});

it('drops the language switcher from the admin header once localization is off, leaving the shop toggle', function () {
    Setting::set('shop_toggle_enabled', '1');
    Setting::set('language_switcher_enabled', '1');
    Language::create(['code' => 'en', 'name' => 'English', 'is_active' => true, 'is_default' => true]);
    Language::create(['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);

    disableFeature('localization');

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertDontSee('Change language', false)
        ->assertSee('Shop On');
});

it('renders the features screen, only in the developer environment', function () {
    app()->instance('env', 'developer');

    Livewire::test(FeaturesIndex::class)
        // Each card shows the name as a title and the bracketed part as its hint.
        ->assertSee('Blog')
        ->assertSee('Write and publish blog posts')
        ->assertSee('Categories')
        ->assertSee('Organise posts and products into categories.')
        ->assertSee('Tags')
        ->assertSee('Chat')
        ->assertSee('File Manager')
        ->assertSee('Theme Settings')
        ->assertSee('Developer Guide');
});

it('lists theme settings and the developer guide as toggleable, default-on features', function () {
    expect(Features::ALL)->toHaveKeys(['theme-settings', 'developer-guide'])
        ->and(Features::DEFAULT_ENABLED)->toContain('theme-settings', 'developer-guide')
        ->and(Features::enabled('theme-settings'))->toBeTrue()
        ->and(Features::enabled('developer-guide'))->toBeTrue();

    disableFeature('developer-guide');

    expect(Features::enabled('developer-guide'))->toBeFalse();
});

it('drops every help link into the developer guide once that feature is off', function () {
    $guideUrl = route('admin.developer-guide');

    expect(Livewire::test(App\Livewire\Admin\Plugins\Index::class)->html())->toContain($guideUrl);

    disableFeature('developer-guide');

    expect(Livewire::test(App\Livewire\Admin\Plugins\Index::class)->html())->not->toContain($guideUrl);
});

it('hides the Theme Settings and Developer Guide links from the sidebar once their features are off', function () {
    $this->seed(AdminMenuSeeder::class);

    $visible = fn () => MenuItem::query()->whereIn('route_name', ['admin.theme-settings', 'admin.developer-guide'])
        ->get()->filter->isVisibleToCurrentUser()->pluck('route_name')->all();

    expect($visible())->toContain('admin.theme-settings', 'admin.developer-guide');

    disableFeature('theme-settings');
    disableFeature('developer-guide');

    expect($visible())->toBe([]);
});

it('404s the features route outside the developer environment', function () {
    app()->instance('env', 'production');

    $this->get(route('admin.features'))->assertNotFound();
});

it('hides the features link from the sidebar outside the developer environment', function () {
    $this->seed(AdminMenuSeeder::class);
    app()->instance('env', 'production');

    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Features');
});

it('shows the features link in the sidebar in the developer environment', function () {
    $this->seed(AdminMenuSeeder::class);
    app()->instance('env', 'developer');

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Features');
});

it('can toggle a feature off through its own admin screen', function () {
    app()->instance('env', 'developer');

    Livewire::test(FeaturesIndex::class)
        ->set('features.chat', false)
        ->call('save');

    expect(Features::enabled('chat'))->toBeFalse();

    $this->get(route('admin.chat'))->assertNotFound();
});

it('saves a feature the moment its switch is toggled, without a save call', function () {
    app()->instance('env', 'developer');

    Livewire::test(FeaturesIndex::class)
        ->set('features.chat', false)
        ->assertDispatched('notify');

    expect(Features::enabled('chat'))->toBeFalse();

    Livewire::test(FeaturesIndex::class)->set('features.chat', true);

    expect(Features::enabled('chat'))->toBeTrue();
});

it('reflects a disabled feature as an unchecked checkbox on reload', function () {
    app()->instance('env', 'developer');
    disableFeature('chat');

    $component = Livewire::test(FeaturesIndex::class);

    expect($component->get('features.chat'))->toBeFalse();
});

it('still enforces access-admin-system for a feature-gated route even when the feature is on', function () {
    $this->seed(RolePermissionSeeder::class);

    $staff = User::factory()->create();
    $staff->assignRole('staff');

    $this->actingAs($staff)->get(route('admin.menu'))->assertForbidden();
});

it('blocks staff from the features screen even in the developer environment', function () {
    app()->instance('env', 'developer');
    $this->seed(RolePermissionSeeder::class);

    $staff = User::factory()->create();
    $staff->assignRole('staff');

    $this->actingAs($staff)->get(route('admin.features'))->assertForbidden();
});

it('allows an admin-role user to reach the features screen in the developer environment', function () {
    app()->instance('env', 'developer');
    $this->seed(RolePermissionSeeder::class);

    $adminRoleUser = User::factory()->create();
    $adminRoleUser->assignRole('admin');

    $this->actingAs($adminRoleUser)->get(route('admin.features'))->assertOk();
});

it('shows the features link in the sidebar for an admin-role user', function () {
    $this->seed(AdminMenuSeeder::class);
    $this->seed(RolePermissionSeeder::class);
    app()->instance('env', 'developer');

    $adminRoleUser = User::factory()->create();
    $adminRoleUser->assignRole('admin');

    $this->actingAs($adminRoleUser)->get(route('admin.dashboard'))->assertOk()->assertSee('Features');
});

it('starts the small Advance tools switched off on a fresh install', function () {
    $this->seed(FeatureSeeder::class);

    foreach (['password-generator', 'json-formatter', 'text-cleaner', 'calendar', 'image-editor'] as $key) {
        expect(Features::enabled($key))->toBeFalse($key.' should start off');
    }
});

it('starts Payment Gateways hidden on a fresh install, until its feature is switched on', function () {
    $this->seed(FeatureSeeder::class);
    $this->seed(AdminMenuSeeder::class);

    $labels = fn () => MenuItem::menuForCurrentUser()->flatMap(fn ($item) => $item->children->pluck('label')->push($item->label));

    expect(Features::enabled('payment-gateways'))->toBeFalse()
        ->and($labels())->not->toContain('Payment Gateways');
    $this->get(route('admin.payment-gateways'))->assertNotFound();

    Feature::where('key', 'payment-gateways')->first()->update(['is_enabled' => true]);
    Feature::flushEnabledMap();

    expect($labels())->toContain('Payment Gateways');
    $this->get(route('admin.payment-gateways'))->assertOk();
});

it('404s an Advance tool until it is switched on, without touching the rest of Advance', function () {
    $this->seed(FeatureSeeder::class);

    // Past the MFA enrolment prompt, so the feature gate is what answers.
    $this->withSession(['mfa.enrolment_skipped.'.Mfa::AUDIENCE_ADMIN => (string) $this->admin->getKey()]);

    $this->get(route('admin.advance.calendar'))->assertNotFound();
    $this->get(route('admin.advance.text-cleaner'))->assertNotFound();

    Feature::whereIn('key', ['advance', 'calendar'])->update(['is_enabled' => true]);
    Feature::flushEnabledMap();

    $this->get(route('admin.advance.calendar'))->assertOk();
    $this->get(route('admin.advance.text-cleaner'))->assertNotFound();
});

it('serves the Image Editor once its feature is on, and saves an edited image to the gallery', function () {
    $this->seed(FeatureSeeder::class);
    $this->withSession(['mfa.enrolment_skipped.'.Mfa::AUDIENCE_ADMIN => (string) $this->admin->getKey()]);

    $this->get(route('admin.advance.image-editor'))->assertNotFound();

    Feature::whereIn('key', ['advance', 'image-editor'])->update(['is_enabled' => true]);
    Feature::flushEnabledMap();

    $this->get(route('admin.advance.image-editor'))->assertOk()->assertSee('Image Editor');

    Storage::fake('public');

    Livewire::test(ImageEditor::class)
        ->set('upload', UploadedFile::fake()->image('edit.png', 40, 30))
        ->call('saveToLibrary', 'My edit')
        ->assertHasNoErrors();

    $media = MediaLibrary::latest('id')->first();
    expect($media->original_filename)->toBe('My edit.png')
        ->and($media->file_type)->toBe('image')
        ->and($media->metadata['width'])->toBe(40);
});

it('opens the Image Editor on a gallery image from the Media Library', function () {
    $this->seed(FeatureSeeder::class);
    $this->withSession(['mfa.enrolment_skipped.'.Mfa::AUDIENCE_ADMIN => (string) $this->admin->getKey()]);
    Feature::whereIn('key', ['advance', 'image-editor'])->update(['is_enabled' => true]);
    Feature::flushEnabledMap();

    $media = MediaLibrary::create([
        'filename' => 'pic.png', 'original_filename' => 'pic.png', 'mime_type' => 'image/png',
        'file_type' => 'image', 'file_size' => 10, 'disk' => 'public', 'path' => 'media/pic.png',
    ]);

    $this->get(route('admin.advance.image-editor', ['media' => $media->id]))
        ->assertOk()
        ->assertSee('pic.png', false)
        ->assertSee('boot(JSON.parse', false);
});
