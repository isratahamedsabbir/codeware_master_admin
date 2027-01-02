<?php

use App\Livewire\Admin\Languages\Form as LanguageForm;
use App\Livewire\Admin\Languages\Index;
use App\Livewire\Admin\LocaleSwitcher;
use App\Livewire\Admin\Translations\Index as TranslationsIndex;
use App\Models\Language;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Translation;
use App\Models\User;
use App\Support\Locale;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->en = Language::create(['code' => 'en', 'name' => 'English', 'is_active' => true, 'is_default' => true]);
    $this->bn = Language::create(['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);
});

it('keeps the panel language of one user away from the site', function () {
    Livewire::actingAs($this->admin)->test(LocaleSwitcher::class)->call('switchTo', 'bn');

    expect(Cookie::queued(Locale::PANEL_COOKIE)?->getValue())->toBe('bn')
        ->and(Locale::default())->toBe('en');

    $this->actingAs($this->admin)->withCookie(Locale::PANEL_COOKIE, 'bn')->get(config('app.admin_url'))
        ->assertOk()->assertSee('<html lang="bn"', false);

    $this->withCookie(Locale::PANEL_COOKIE, 'bn')->get(config('app.url'));
    expect(app()->getLocale())->toBe('en');
});

it('brings visitors back to the site language when theirs is switched off', function () {
    $this->get('/?lang=bn');
    expect(app()->getLocale())->toBe('bn');

    $this->bn->update(['is_active' => false]);
    $this->get('/');
    expect(app()->getLocale())->toBe('en');
});

it('shows content in the language it was written in when a translation is missing', function () {
    $this->bn->makeDefault();
    Locale::set('bn');
    $product = Product::factory()->published()->create(['name' => ['bn' => 'বাংলা পণ্য']]);
    $page = Page::factory()->published()->create(['title' => ['bn' => 'পাতা'], 'seo_title' => ['bn' => 'এসইও']]);

    app()->setLocale('en');

    expect(Product::find($product->id)->name)->toBe('বাংলা পণ্য')
        ->and(Page::find($page->id)->getTranslation('seo_title', 'en'))->toBe('এসইও');

    $this->getJson('/api/v1/products?locale=en')->assertJsonPath('data.0.name', 'বাংলা পণ্য');
});

it('prefers the primary language over any other as the fallback', function () {
    $this->bn->makeDefault();
    Language::create(['code' => 'ar', 'name' => 'Arabic', 'direction' => 'rtl', 'is_active' => true]);
    $product = Product::factory()->published()->create(['name' => ['en' => 'Lamp', 'bn' => 'বাতি']]);

    app()->setLocale('ar');
    expect(Product::find($product->id)->name)->toBe('বাতি');
});

it('finds a product by a name that has no translation', function () {
    Product::factory()->published()->create(['name' => ['en' => 'Zebra lamp']]);
    Product::factory()->published()->create(['name' => ['en' => 'Other', 'bn' => 'চেয়ার']]);

    expect($this->getJson('/api/v1/products?locale=bn&search=Zebra')->json('data'))->toHaveCount(1)
        ->and($this->getJson('/api/v1/products?locale=bn&search='.urlencode('চেয়ার'))->json('data'))->toHaveCount(1);
});

it('never changes the code of an existing language', function () {
    Livewire::actingAs($this->admin)->test(LanguageForm::class, ['id' => $this->bn->id])
        ->set('code', 'bd')->set('name', 'Bangla')->call('save')->assertHasNoErrors();

    expect($this->bn->fresh()->only('code', 'name'))->toBe(['code' => 'bn', 'name' => 'Bangla']);
});

it('scans theme strings and brings in the shipped translations', function () {
    Translation::create(['group' => '*', 'key' => 'Add to cart', 'locale' => 'bn', 'value' => null]);
    Translation::create(['group' => '*', 'key' => 'Top categories', 'locale' => 'bn', 'value' => 'নিজের লেখা']);

    $this->artisan('translations:scan')->assertSuccessful();

    $bn = Translation::where('locale', 'bn')->pluck('value', 'key');

    expect($bn['Top categories'])->toBe('নিজের লেখা')
        ->and($bn['Add to cart'])->toBe('কার্টে যোগ করুন')
        ->and($bn[':count item|:count items'])->toBe(':count টি পণ্য')
        ->and(Translation::where('locale', 'en')->where('key', 'Top categories')->value('value'))->toBe('Top categories');

    $before = Translation::count();
    $this->artisan('translations:scan');
    expect(Translation::count())->toBe($before);
});

it('keeps two keys that differ only in letter case', function () {
    Livewire::actingAs($this->admin)->test(TranslationsIndex::class)
        ->set('newKey', 'Zebra Crossing')->call('addKey')->assertHasNoErrors()
        ->set('newKey', 'Zebra crossing')->call('addKey')->assertHasNoErrors();
});

it('has a Bangla message for every validation rule', function () {
    $flat = fn (string $locale) => array_keys(Arr::dot(Arr::except(require lang_path("{$locale}/validation.php"), ['attributes', 'custom'])));

    expect($flat('bn'))->toEqualCanonicalizing($flat('en'));
});

it('translates every string the storefront themes print', function () {
    $bn = json_decode(File::get(lang_path('bn.json')), true);
    $missing = [];

    foreach ([...File::allFiles(base_path('themes')), ...File::allFiles(resource_path('views/livewire/frontend')), ...File::allFiles(resource_path('views/frontend'))] as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        // A theme's settings screens are admin markup.
        if (! str_ends_with($path, '.blade.php') || (str_contains($path, '/themes/') && ! str_contains($path, '/views/'))) {
            continue;
        }

        preg_match_all('/(?:__|trans_choice)\(\s*([\'"])((?:\\\\.|(?!\1).)+)\1/s', $file->getContents(), $found, PREG_SET_ORDER);

        foreach ($found as [, $quote, $key]) {
            $key = str_replace('\\'.$quote, $quote, $key);
            $key = $quote === '"' ? str_replace('\n', "\n", $key) : $key;

            if (! isset($bn[$key]) && ! str_contains($key, '$') && ! preg_match('/^(auth|pagination|passwords|validation)\./', $key)) {
                $missing[$key] = $path;
            }
        }
    }

    expect($missing)->toBe([]);
});

it('mirrors the panel for a right-to-left language', function () {
    Language::create(['code' => 'ar', 'name' => 'Arabic', 'direction' => 'rtl', 'is_active' => true]);

    $this->actingAs($this->admin)->withCookie(Locale::PANEL_COOKIE, 'ar')->get(config('app.admin_url'))
        ->assertSee('<html lang="ar" dir="rtl"', false);
});

it('offers the language menu in every theme, unless it is switched off', function (string $theme) {
    Setting::set('site_theme', $theme);

    $this->get('/')->assertOk()->assertSee('lang=bn', false);

    Setting::set('language_switcher_enabled', '0');
    $this->get('/')->assertOk()->assertDontSee('lang=bn', false);
})->with(['classic_ecommerce', 'modern_ecommerce', 'company', 'default', 'news', 'portfolio', 'split', 'video']);

it('saves one translation on its own and warns about a part left out', function () {
    $row = Translation::create(['group' => '*', 'key' => 'Hello :name', 'locale' => 'bn', 'value' => null]);
    Translation::create(['group' => '*', 'key' => 'Hello :name', 'locale' => 'en', 'value' => 'Hello :name']);

    $screen = Livewire::actingAs($this->admin)->test(TranslationsIndex::class)->assertSet('localeFilter', 'bn')->assertSee('Hello :name');

    $screen->call('saveValue', $row->id, ' হ্যালো ')->assertReturned(['value' => 'হ্যালো', 'translated' => 1, 'total' => 1, 'missing' => [':name']]);
    expect($row->fresh()->value)->toBe('হ্যালো');

    $screen->call('saveValue', $row->id, '');
    expect($row->fresh()->value)->toBeNull();
});

it('filters the texts by state and by where they are shown', function () {
    foreach (['Add to cart' => 'কার্টে যোগ করুন', 'Scan complete zebra' => null] as $key => $value) {
        Translation::create(['group' => '*', 'key' => $key, 'locale' => 'bn', 'value' => $value]);
    }

    Livewire::actingAs($this->admin)->test(TranslationsIndex::class)
        ->set('filter', 'untranslated')->assertSee('Scan complete zebra')->assertDontSee('Add to cart')
        ->set('filter', 'all')->set('area', 'website')->assertSee('Add to cart')->assertDontSee('Scan complete zebra')
        ->set('area', 'admin')->assertSee('Scan complete zebra')->assertDontSee('Add to cart');
});

it('shows each language as a card and hides one with its switch', function () {
    Livewire::actingAs($this->admin)->test(Index::class)
        ->assertSee('বাংলা')->assertSee('Main language')
        ->call('toggleActive', $this->bn->id)->assertSee('Hidden');

    expect($this->bn->fresh()->is_active)->toBeFalse();
});

it('fills in a new language from the picked preset', function () {
    Livewire::actingAs($this->admin)->test(LanguageForm::class)
        ->set('preset', 'ar')
        ->assertSet('code', 'ar')->assertSet('direction', 'rtl')->assertSet('native_name', 'العربية')
        ->call('save')->assertHasNoErrors();

    expect(Language::where('code', 'ar')->value('direction'))->toBe('rtl');
});

it('never counts the original language as untranslated', function () {
    Translation::create(['group' => '*', 'key' => 'Hello there', 'locale' => 'en', 'value' => null]);

    Livewire::actingAs($this->admin)->test(Index::class)->assertSee('Original language of the site');
    Livewire::actingAs($this->admin)->test(TranslationsIndex::class)
        ->set('localeFilter', 'en')->assertSee('The site is written in this language')->assertDontSee('Not translated');
});

it('offers the texts that are not in the list yet, until they are brought in', function () {
    $screen = Livewire::actingAs($this->admin)->test(TranslationsIndex::class)->assertSee('Bring in');

    $screen->call('scan')->assertSee('Find new texts')->assertDontSee('Bring in');
});
