<?php

use App\Livewire\Admin\ThemeSettings\Editor;
use App\Models\CmsSection;
use App\Models\Language;
use App\Models\Page;
use App\Models\PortfolioItem;
use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\HeroSlides;
use App\Support\Mfa;
use App\Support\Themes;
use App\Support\ThemeSettings;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;
use Themes\Portfolio\Database\Seeders\MenuSeeder as PortfolioMenuSeeder;

/*
 * The on-site editor: the panel opens the live storefront in editing mode, and the
 * page is edited from a drawer on the page itself.
 */

beforeEach(function () {
    Page::factory()->published()->create(['title' => ['en' => 'Home', 'bn' => ''], 'slug' => 'home', 'sort_order' => 0]);
    Setting::set('site_theme', 'portfolio');
    Themes::forget();
    $this->seed(PortfolioMenuSeeder::class);
});

it('shows no editor bar to an ordinary visitor', function () {
    $this->get('/')->assertOk()->assertDontSee('cw-site-editor', false);
});

it('rejects an unsigned entry link', function () {
    $this->get('/_site-editor/enter')->assertForbidden();
});

it('switches the storefront into editing mode through the panel-minted signed link', function () {
    $this->get(siteEditorLink())->assertRedirect('/');

    $this->get('/')->assertOk()->assertSee('cw-site-editor', false)->assertSee('cw-se-edit', false);

    $this->get('/_site-editor/exit')->assertRedirect();
    $this->get('/')->assertDontSee('cw-site-editor', false);
});

it('stops editing once the admin logs out of the panel', function () {
    $panel = str_repeat('a', 40);

    $this->get(siteEditorLink(panelSession: $panel));
    $this->get('/')->assertSee('cw-site-editor', false);

    session()->getHandler()->destroy($panel);

    $this->get('/')->assertOk()->assertDontSee('cw-site-editor', false)->assertDontSee('data-edit=', false);
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_hero_title', 'value' => 'x'])->assertForbidden();
});

it('stops editing when the admin is blocked', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->admin()->create();

    $this->get(siteEditorLink($admin));
    $admin->forceFill(['is_blocked' => true])->save();

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_hero_title', 'value' => 'x'])->assertForbidden();
});

it('mints the entry link only for an admin', function () {
    $this->seed(RolePermissionSeeder::class);
    config(['security.require_admin_mfa' => false]);

    $url = route('admin.theme-settings.design', 'portfolio');

    $this->get($url)->assertRedirect();
    expect($this->get($url)->headers->get('Location'))->not->toContain('/_site-editor/enter');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->withSession(['mfa.enrolment_skipped.'.Mfa::AUDIENCE_ADMIN => $admin->id]);
    $this->get($url)->assertRedirectContains('/_site-editor/enter');

    $staff = User::factory()->staff()->create();
    $this->actingAs($staff)->withSession(['mfa.enrolment_skipped.'.Mfa::AUDIENCE_ADMIN => $staff->id]);
    $this->get($url)->assertForbidden();
});

it('renders one page group in the framed editor and tells the parent when saved', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::withQueryParams(['page' => 'home'])
        ->test(Editor::class, ['slug' => 'portfolio'])
        ->assertSee('Profile')
        ->assertSet('selectedGroup', 'home')
        ->call('save')
        ->assertDispatched('site-editor-saved');
});

it('marks text as editable only while editing, and saves an in-place edit', function () {
    $this->get('/')->assertDontSee('data-edit=', false);

    $this->get(siteEditorLink());
    $this->get('/')->assertSee('data-edit="theme_portfolio_hero_title"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_hero_title', 'value' => '  Backend Engineer '])
        ->assertOk();
    expect(ThemeSettings::text('portfolio', 'theme_portfolio_hero_title'))->toBe('Backend Engineer');

    // A key no admin form declares cannot be written from the page.
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_undeclared', 'value' => 'x'])->assertStatus(422);
    $this->postJson('/_site-editor/save', ['key' => 'mail_password', 'value' => 'x'])->assertStatus(422);
});

it('writes a list field back to the row it was rendered from', function () {
    ThemeSettings::merge('portfolio', ['theme_portfolio_experiences' => [
        ['role' => '', 'description' => 'blank-titled, hidden'],
        ['role' => 'Shop', 'description' => 'Old'],
    ]]);

    $this->get(siteEditorLink());
    $this->get('/')->assertSee('data-edit="theme_portfolio_experiences|1|description"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_experiences', 'row' => 1, 'field' => 'description', 'value' => 'New'])->assertOk();

    expect(ThemeSettings::rows('portfolio', 'theme_portfolio_experiences')[1]['description'])->toBe('New');
});

it('refuses an in-place save outside an editing session', function () {
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_hero_title', 'value' => 'x'])->assertForbidden();
});

it('adds, edits and deletes a list row from the page, within the form-declared limit', function () {
    ThemeSettings::merge('portfolio', ['theme_portfolio_experiences' => [['role' => 'One', 'description' => 'a']]]);

    $this->get(siteEditorLink());
    $this->get('/')->assertSee('data-edit-list="theme_portfolio_experiences"', false)->assertSee('data-edit-row="0"', false);

    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_experiences', 'values' => ['role' => 'Two', 'company' => 'Acme']])->assertOk();
    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_experiences', 'row' => 0, 'values' => ['role' => 'One!']])->assertOk();

    $rows = ThemeSettings::rows('portfolio', 'theme_portfolio_experiences');
    expect($rows)->toHaveCount(2)->and($rows[0]['role'])->toBe('One!')->and($rows[0]['description'])->toBe('a')->and($rows[1]['company'])->toBe('Acme');

    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_experiences', 'row' => 0, 'delete' => true])->assertOk();
    expect(ThemeSettings::rows('portfolio', 'theme_portfolio_experiences'))->toHaveCount(1);

    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_undeclared', 'values' => ['title' => 'x']])->assertStatus(422);
});

it('refuses list changes outside an editing session', function () {
    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_projects', 'values' => ['title' => 'x']])->assertForbidden();
});

it('lets the hero photo be replaced with a Media Library image', function () {
    $this->get(siteEditorLink());
    $this->get('/')->assertSee('data-edit-image="theme_portfolio_photo"', false)
        ->assertSee('site-editor\\/media-picker', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_photo', 'value' => '/storage/media/me.jpg'])->assertOk();
    expect(ThemeSettings::text('portfolio', 'theme_portfolio_photo'))->toBe('/storage/media/me.jpg');
});

it('makes the footer text editable and renders what was saved', function () {
    $this->get(siteEditorLink());
    $this->get('/')->assertSee('data-edit="theme_portfolio_footer_copyright"', false)->assertSee('data-edit="theme_portfolio_footer_about"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_footer_copyright', 'value' => '© {year} {name} — built in Dhaka'])->assertOk();
    $this->get('/')->assertSee('built in Dhaka');
});

it('serves the Media Library picker page to an admin, frameable by the site', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->withSession(['mfa.enrolment_skipped.'.Mfa::AUDIENCE_ADMIN => $admin->id]);

    $res = $this->get(route('admin.site-editor.media-picker'))->assertOk();

    expect($res->headers->has('X-Frame-Options'))->toBeFalse()
        ->and((string) $res->headers->get('Content-Security-Policy').(string) $res->headers->get('Content-Security-Policy-Report-Only'))->toContain('frame-ancestors');
});

it('makes each section heading editable and renders a saved one', function () {
    // The projects section is only printed once there is a project to show.
    PortfolioItem::create(['type' => PortfolioItem::TYPE_PROJECT, 'title' => 'Shop rebuild', 'status' => 'active']);

    $this->get('/')->assertDontSee('theme_portfolio_section_projects_title', false);

    $this->get(siteEditorLink());
    $this->get('/')->assertSee('data-edit="theme_portfolio_section_projects_title"', false)->assertSee('Featured projects');

    foreach (['eyebrow', 'title'] as $part) {
        $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_section_projects_'.$part, 'value' => "Custom {$part}"])->assertOk();
    }

    $this->get('/')->assertSee('Custom title')->assertSee('Custom eyebrow')->assertDontSee('Featured projects');
});

it('keeps a list intact when a section heading is saved beside it', function () {
    // Page-group settings nest on their first word: a heading key must not share it with a list.
    ThemeSettings::merge('portfolio', ['theme_portfolio_projects' => [['title' => 'Keep me']], 'theme_portfolio_section_projects_title' => 'My work']);

    expect(ThemeSettings::rows('portfolio', 'theme_portfolio_projects')[0]['title'])->toBe('Keep me')
        ->and(ThemeSettings::text('portfolio', 'theme_portfolio_section_projects_title'))->toBe('My work');
});

/*
 * The same editing works on every theme: each marks the text and lists its own
 * admin forms declare, and the save endpoints follow whichever theme is live.
 */

it('edits the default theme intro in place, even while it is empty', function () {
    Setting::set('site_theme', 'default');
    Themes::forget();

    $this->get('/')->assertOk()->assertDontSee('data-edit=', false);

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()
        ->assertSee('data-edit="theme_default_intro_heading"', false)
        ->assertSee('data-edit="theme_default_intro_text"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_default_intro_heading', 'value' => 'Welcome back'])->assertOk();
    expect(ThemeSettings::text('default', 'theme_default_intro_heading'))->toBe('Welcome back');

    // Another theme's keys are not writable while this one is live.
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_hero_title', 'value' => 'x'])->assertStatus(422);
});

it('edits the news theme tagline in place', function () {
    Setting::set('site_theme', 'news');
    Themes::forget();

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()->assertSee('data-edit="theme_news_tagline"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_news_tagline', 'value' => 'All the news'])->assertOk();
    expect(ThemeSettings::text('news', 'theme_news_tagline'))->toBe('All the news');
});

it('lets the modern theme add, edit and remove hero slides and promo tiles from the page', function () {
    Setting::set('site_theme', 'modern_ecommerce');
    Themes::forget();

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()
        ->assertSee('data-edit-list="theme_modern_ecommerce_hero_slides"', false)
        ->assertSee('data-edit-list="theme_modern_ecommerce_promos"', false);

    $slides = 'theme_modern_ecommerce_hero_slides';
    $this->postJson('/_site-editor/row', ['key' => $slides, 'row' => null, 'values' => ['title' => 'SUMMER', 'badge' => 'NEW']])->assertOk()
        ->assertJsonPath('rows.0.title', 'SUMMER');

    // The saved slide is now a real, editable row (sample slides carry no markers).
    $this->get('/')->assertSee('data-edit="'.$slides.'|0|title"', false);
    $this->postJson('/_site-editor/save', ['key' => $slides, 'row' => 0, 'field' => 'title', 'value' => 'WINTER'])->assertOk();
    expect(ThemeSettings::rows('modern_ecommerce', $slides)[0]['title'])->toBe('WINTER');

    $promos = 'theme_modern_ecommerce_promos';
    $this->postJson('/_site-editor/row', ['key' => $promos, 'row' => null, 'values' => ['alt' => 'Sale', 'image' => '/storage/media/x.jpg']])->assertOk();
    $this->get('/')->assertSee('data-edit-row="0"', false)->assertSee('/storage/media/x.jpg', false);

    $this->postJson('/_site-editor/row', ['key' => $slides, 'row' => 0, 'delete' => true])->assertOk();
    expect(ThemeSettings::rows('modern_ecommerce', $slides))->toBe([]);
});

it('edits the classic theme footer, header and wording on the page', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Setting::set('contact_phone', '+880 1000');
    Themes::forget();

    $this->get(siteEditorLink());
    $html = $this->get('/')->assertOk()->getContent();

    foreach (['site_name', 'contact_phone', 'contact_email', 'contact_address', 'site_tagline', 'theme_classic_ecommerce_footer_links_title', 'theme_classic_ecommerce_benefit_1_title'] as $key) {
        expect($html)->toContain('data-edit="'.$key.'"');
    }

    // Site-wide contact details are written to Settings...
    $this->postJson('/_site-editor/save', ['key' => 'contact_phone', 'value' => '+880 2000'])->assertOk();
    expect(Setting::get('contact_phone'))->toBe('+880 2000');

    // A text cannot be emptied on the page: it would vanish with nothing left to click.
    foreach (['contact_phone', 'contact_email', 'theme_classic_ecommerce_benefit_1_title'] as $key) {
        $this->postJson('/_site-editor/save', ['key' => $key, 'value' => '  '])->assertStatus(422);
    }
    expect(Setting::get('contact_phone'))->toBe('+880 2000');

    // One left blank in Settings still has a place to type it, in both the header and the footer.
    Setting::set('contact_phone', '');
    expect(substr_count($this->get('/')->getContent(), 'data-edit="contact_phone"'))->toBe(2);

    // ...but only the ones a storefront prints.
    $this->postJson('/_site-editor/save', ['key' => 'mail_password', 'value' => 'x'])->assertStatus(422);

    // Built-in wording is replaced by the owner's copy.
    $this->postJson('/_site-editor/save', ['key' => 'theme_classic_ecommerce_benefit_1_title', 'value' => 'Cash on delivery'])->assertOk();
    $this->get('/')->assertSee('Cash on delivery');
    $this->get('/_site-editor/exit');
    $this->get('/')->assertSee('Cash on delivery')->assertDontSee('data-edit=', false);
});

it('lets the classic theme hero slider and promo tiles be edited on the page', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Themes::forget();

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()
        ->assertSee('data-edit-list="home_hero_slides"', false)
        ->assertSee('data-edit-tile="pill"', false)
        ->assertSee('data-edit-list="home_promos"', false);

    $this->postJson('/_site-editor/row', ['key' => 'home_hero_slides', 'row' => null, 'values' => ['image' => '/storage/media/a.jpg', 'title' => 'Sale', 'junk' => 'x']])
        ->assertOk()->assertJsonPath('rows.0.title', 'Sale');
    $this->postJson('/_site-editor/row', ['key' => 'home_hero_slides', 'row' => null, 'values' => ['title' => 'No picture yet']])->assertOk();

    // The page's slide 0 is stored slide 0; the picture-less slide does not shift it.
    $this->get('/')->assertSee('data-edit="home_hero_slides|0|title"', false);
    $this->postJson('/_site-editor/save', ['key' => 'home_hero_slides', 'row' => 0, 'field' => 'title', 'value' => 'Big sale'])->assertOk();
    expect(HeroSlides::stored()[0]['title'])->toBe('Big sale')
        ->and(HeroSlides::stored()[0])->not->toHaveKey('junk')
        ->and(HeroSlides::stored())->toHaveCount(2);

    $this->postJson('/_site-editor/save', ['key' => 'home_promo_banner_1', 'value' => '/storage/media/p.jpg'])->assertOk();
    expect(Setting::get('home_promo_banner_1'))->toBe('/storage/media/p.jpg');

    $this->postJson('/_site-editor/row', ['key' => 'home_hero_slides', 'row' => 1, 'delete' => true])->assertOk();
    expect(HeroSlides::stored())->toHaveCount(1);

    // Only the classic theme may write the site-wide hero list from the page... as long as it is live.
    $this->get('/_site-editor/exit');
    $this->postJson('/_site-editor/row', ['key' => 'home_hero_slides', 'row' => null, 'values' => ['title' => 'x']])->assertForbidden();
});

it('edits the sections of a CMS page card by card, and the section heading', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Themes::forget();

    $page = Page::factory()->published()->create(['title' => ['en' => 'About', 'bn' => ''], 'slug' => 'about']);
    $section = CmsSection::create([
        'page_id' => $page->id, 'name' => 'Our Story', 'sort_order' => 0, 'status' => 'active',
        'cards' => [
            ['title' => 'Intro', 'description' => 'We are a store.'],
            ['title' => 'What We Do', 'description' => 'We source things.'],
        ],
    ]);
    $key = 'cms_section_'.$section->id;

    $this->get('/about')->assertOk()->assertDontSee('data-edit', false);

    $this->get(siteEditorLink());
    $this->get('/about')->assertOk()
        ->assertSee('data-edit-list="'.$key.'"', false)
        ->assertSee('data-edit="'.$key.'_name"', false)
        ->assertSee('data-edit="'.$key.'|1|title"', false)
        ->assertSee('data-edit-row="1"', false);

    $this->postJson('/_site-editor/save', ['key' => $key.'_name', 'value' => 'Who we are'])->assertOk();
    $this->postJson('/_site-editor/save', ['key' => $key, 'row' => 1, 'field' => 'title', 'value' => 'What we do'])->assertOk();
    $this->postJson('/_site-editor/save', ['key' => $key, 'row' => 1, 'field' => 'bogus', 'value' => 'x'])->assertStatus(422);

    $this->postJson('/_site-editor/row', ['key' => $key, 'row' => null, 'values' => ['title' => 'Our promise', 'description' => 'Made right.', 'junk' => 'x']])
        ->assertOk()->assertJsonPath('rows.2.title', 'Our promise');

    $fresh = $section->fresh();
    expect($fresh->name)->toBe('Who we are')
        ->and($fresh->cards[1]['title'])->toBe('What we do')
        ->and($fresh->cards)->toHaveCount(3)
        ->and($fresh->cards[2])->not->toHaveKey('junk');

    $this->postJson('/_site-editor/row', ['key' => $key, 'row' => 0, 'delete' => true])->assertOk();
    expect($section->fresh()->cards)->toHaveCount(2);

    // A section that does not exist cannot be written.
    $this->postJson('/_site-editor/row', ['key' => 'cms_section_999999', 'row' => null, 'values' => ['title' => 'x']])->assertStatus(422);
});

it('renders CMS sections on every theme, with editor markers only while editing', function (string $theme) {
    Setting::set('site_theme', $theme);
    Themes::forget();

    $home = Page::where('slug', 'home')->first() ?? Page::factory()->published()->create(['slug' => 'home']);
    $sections = [];
    foreach (['home' => $home] + collect(['about', 'faq', 'terms'])->mapWithKeys(fn ($slug) => [$slug => Page::factory()->published()->create(['title' => ['en' => ucfirst($slug), 'bn' => ''], 'slug' => $slug])])->all() as $slug => $page) {
        $sections[$slug] = CmsSection::create([
            'page_id' => $page->id, 'name' => 'Section '.$slug, 'sort_order' => 0, 'status' => 'active',
            'cards' => [['title' => 'First '.$slug, 'description' => 'Body one '.$slug], ['title' => 'Second '.$slug, 'description' => 'Body two', 'subtitle' => 'Sub']],
        ]);
    }

    $missing = [];
    foreach (['/' => 'home', '/about' => 'about', '/faq' => 'faq', '/terms' => 'terms'] as $url => $slug) {
        $res = $this->get($url);
        if ($res->status() === 404 || ($theme === 'news' && $url === '/')) {
            continue; // this theme has no page of that kind (the news home is the post feed)
        }
        $res->assertOk();
        if (! str_contains($res->getContent(), 'Body one '.$slug)) {
            $missing[] = $url;
        }
        $res->assertDontSee('data-edit-list', false);
    }

    expect($missing)->toBe([]);

    $this->get(siteEditorLink());

    $marked = 0;
    foreach (['/' => 'home', '/about' => 'about', '/faq' => 'faq', '/terms' => 'terms'] as $url => $slug) {
        $res = $this->get($url);
        if ($res->status() === 404 || ($theme === 'news' && $url === '/')) {
            continue;
        }
        $res->assertOk();
        if (str_contains($res->getContent(), 'data-edit-list="cms_section_'.$sections[$slug]->id.'"')) {
            $marked++;
            $res->assertSee('data-edit="cms_section_'.$sections[$slug]->id.'|0|', false);
        }
    }

    expect($marked)->toBeGreaterThan(0);
})->with(['classic_ecommerce', 'modern_ecommerce', 'news', 'portfolio']);

it('edits a classic promo tile picture and link together', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Themes::forget();

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()
        ->assertSee('data-edit-list="home_promos"', false)
        ->assertSee('data-edit-row="0"', false)
        ->assertSee('data-edit-row="1"', false)
        ->assertSee('data-edit-open', false);

    $this->postJson('/_site-editor/row', ['key' => 'home_promos', 'row' => 1, 'values' => ['image' => '/storage/media/b.jpg', 'link' => '/shop?category=tea']])
        ->assertOk()->assertJsonPath('rows.1.link', '/shop?category=tea');

    expect(Setting::get('home_promo_banner_2'))->toBe('/storage/media/b.jpg')
        ->and(ThemeSettings::text('classic_ecommerce', 'theme_classic_ecommerce_promo_2_link'))->toBe('/shop?category=tea');

    // The saved tile renders with its own link.
    $this->get('/')->assertSee('/shop?category=tea', false);

    // Only slots 0 and 1 exist; a delete empties the slot.
    $this->postJson('/_site-editor/row', ['key' => 'home_promos', 'row' => 2, 'values' => ['image' => 'x']])->assertStatus(422);
    $this->postJson('/_site-editor/row', ['key' => 'home_promos', 'row' => 1, 'delete' => true])->assertOk();
    expect(Setting::get('home_promo_banner_2'))->toBe('');
});

it('edits the home section headings on the classic and modern themes', function (string $theme, array $keys) {
    Setting::set('site_theme', $theme);
    Themes::forget();
    $this->seed(RolePermissionSeeder::class);

    // Products so the sections render.
    foreach (range(1, 3) as $n) {
        $product = Product::factory()->published()->create();
        pairPageFor($product, 'product', 'item-'.$n, User::factory()->create()->id);
    }

    $this->get(siteEditorLink());
    $html = $this->get('/')->assertOk()->getContent();

    foreach ($keys as $key) {
        expect($html)->toContain('data-edit="theme_'.$theme.'_'.$key.'"');
        $this->postJson('/_site-editor/save', ['key' => 'theme_'.$theme.'_'.$key, 'value' => 'Custom '.$key])->assertOk();
    }

    $this->get('/_site-editor/exit');
    $after = $this->get('/')->assertOk()->getContent();
    foreach ($keys as $key) {
        expect($after)->toContain('Custom '.$key);
    }
})->with([
    'classic' => ['classic_ecommerce', ['home_new_title']],
    'modern' => ['modern_ecommerce', ['new_arrival_title', 'view_all_label', 'trust_1_title', 'trust_3_text']],
]);

it('never lets the site name be saved blank, and falls back to the app name if it is', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Setting::set('site_name', 'Acme');
    Themes::forget();

    $this->get(siteEditorLink());
    $this->postJson('/_site-editor/save', ['key' => 'site_name', 'value' => ''])->assertStatus(422);
    expect(Setting::get('site_name'))->toBe('Acme');

    // A blank already in the database (saved before this guard) still prints a name.
    Setting::set('site_name', '');
    $this->get('/')->assertOk()->assertSee(config('app.name'));
});

it('edits story headlines, category names and the wording of the news theme on the page', function () {
    Setting::set('site_theme', 'news');
    Themes::forget();

    $post = Post::factory()->published()->create([
        'title' => ['en' => 'Original headline', 'bn' => ''],
        'description' => ['en' => 'Body text of the story.', 'bn' => ''],
        'published_at' => now(),
    ]);
    Page::factory()->published()->create(['title' => ['en' => 'Original headline', 'bn' => ''], 'slug' => 'original-headline', 'type' => 'post', 'post_id' => $post->id]);

    $this->get('/')->assertOk()->assertDontSee('data-edit', false);

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()->assertSee('data-edit="post_'.$post->id.'_title"', false);
    $this->get('/original-headline')->assertOk()->assertSee('data-edit="post_'.$post->id.'_title"', false);
    $this->get('/blog')->assertOk()->assertSee('data-edit="theme_news_latest_title"', false);

    $this->postJson('/_site-editor/save', ['key' => 'post_'.$post->id.'_title', 'value' => 'Breaking: new headline'])->assertOk();
    expect($post->fresh()->getTranslation('title', 'en'))->toBe('Breaking: new headline');

    // A headline cannot be blanked, and an unknown post is refused.
    $this->postJson('/_site-editor/save', ['key' => 'post_'.$post->id.'_title', 'value' => ''])->assertStatus(422);
    $this->postJson('/_site-editor/save', ['key' => 'post_999999_title', 'value' => 'x'])->assertStatus(422);
    // The field name must match the model: a post has no "name".
    $this->postJson('/_site-editor/save', ['key' => 'post_'.$post->id.'_name', 'value' => 'x'])->assertStatus(422);

    $this->postJson('/_site-editor/save', ['key' => 'theme_news_latest_title', 'value' => 'Top stories'])->assertOk();
    $this->get('/_site-editor/exit');
    $this->get('/blog')->assertOk()->assertSee('Top stories')->assertSee('Breaking: new headline')->assertDontSee('data-edit', false);
});

it('offers the theme font picker on the page and saves the pick', function (string $theme) {
    Setting::set('site_theme', $theme);
    Themes::forget();

    $this->get('/')->assertDontSee('cw-se-font', false);

    $this->get(siteEditorLink());
    $key = 'theme_'.$theme.'_font';
    $html = $this->get('/')->assertOk()->assertSee('id="cw-se-font"', false)->getContent();
    expect($html)->toContain('"key":"'.$key.'"')->toContain('System font');

    $this->postJson('/_site-editor/save', ['key' => $key, 'value' => 'system'])->assertOk();
    expect(ThemeSettings::text($theme, $key))->toBe('system');

    // "Theme default" is a real choice: blank is stored.
    $this->postJson('/_site-editor/save', ['key' => $key, 'value' => ''])->assertOk();
    expect(ThemeSettings::text($theme, $key))->toBe('');
})->with(['portfolio', 'classic_ecommerce', 'modern_ecommerce', 'news']);

it('lets the theme colours be changed on the page, within what the theme declares', function (string $theme, string $field, string $var) {
    Setting::set('site_theme', $theme);
    Themes::forget();

    $this->get('/')->assertDontSee('cw-se-colors', false);

    $this->get(siteEditorLink());
    $html = $this->get('/')->assertOk()->assertSee('id="cw-se-colors"', false)->getContent();
    $key = 'theme_'.$theme.'_'.$field;
    expect($html)->toContain($key)->toContain($var);

    $this->postJson('/_site-editor/save', ['key' => $key, 'value' => '#112233'])->assertOk();
    expect(ThemeSettings::text($theme, $key))->toBe('#112233');
    $this->get('/_site-editor/exit');
    $this->get('/')->assertSee('#112233', false);

    // Blank puts the theme's own colour back; anything that is not a hex colour is refused.
    $this->get(siteEditorLink());
    $this->postJson('/_site-editor/save', ['key' => $key, 'value' => ''])->assertOk();
    $this->postJson('/_site-editor/save', ['key' => $key, 'value' => 'red; background:url(x)'])->assertStatus(422);
    expect(ThemeSettings::text($theme, $key))->toBe('');
})->with([
    'classic' => ['classic_ecommerce', 'header_bg_color', '--color-sf-header'],
    'modern' => ['modern_ecommerce', 'accent_color', '--me-accent'],
    'news' => ['news', 'accent_color', '--nw-accent'],
]);

it('offers no colour picker for a theme that declares no colours', function () {
    Setting::set('site_theme', 'portfolio');
    Themes::forget();
    $this->get(siteEditorLink());
    $this->get('/')->assertOk()->assertDontSee('id="cw-se-colors"', false);
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_header_bg_color', 'value' => '#112233'])->assertStatus(422);
});

it('keeps a Bangla copy of list rows, slides and cards beside the English one', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Themes::forget();
    Language::query()->updateOrCreate(['code' => 'bn'], ['name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);
    Language::query()->updateOrCreate(['code' => 'en'], ['name' => 'English', 'native_name' => 'English', 'is_active' => true, 'is_default' => true]);

    $this->get(siteEditorLink());

    // English first: the base copy.
    $this->postJson('/_site-editor/row', ['key' => 'home_hero_slides', 'row' => null, 'values' => ['image' => '/storage/media/a.jpg', 'title' => 'Big sale', 'description' => 'Everything half price']])->assertOk();

    // Then Bangla: the same slide gets title_bn / description_bn, and its picture is untouched.
    $this->get('/?lang=bn');
    $this->postJson('/_site-editor/save', ['key' => 'home_hero_slides', 'row' => 0, 'field' => 'title', 'value' => 'বড় ছাড়'])->assertOk();
    $this->postJson('/_site-editor/row', ['key' => 'home_hero_slides', 'row' => 0, 'values' => ['description_bn' => 'সবকিছু অর্ধেক দামে', 'image_bn' => 'x', 'junk_bn' => 'x']])->assertOk();

    $slide = HeroSlides::stored()[0];
    expect($slide['title'])->toBe('Big sale')
        ->and($slide['title_bn'])->toBe('বড় ছাড়')
        ->and($slide['description_bn'])->toBe('সবকিছু অর্ধেক দামে')
        ->and($slide['image'])->toBe('/storage/media/a.jpg')
        ->and($slide)->not->toHaveKey('image_bn')->not->toHaveKey('junk_bn');

    // Each visitor reads their own language, falling back to the base copy.
    $this->get('/?lang=bn')->assertSee('বড় ছাড়');
    $this->get('/?lang=en')->assertSee('Big sale')->assertDontSee('বড় ছাড়');
});

it('reads a card in the visitor language and writes the other copy beside it', function () {
    Setting::set('site_theme', 'classic_ecommerce');
    Themes::forget();
    Language::query()->updateOrCreate(['code' => 'bn'], ['name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);
    Language::query()->updateOrCreate(['code' => 'en'], ['name' => 'English', 'native_name' => 'English', 'is_active' => true, 'is_default' => true]);
    $page = Page::factory()->published()->create(['title' => ['en' => 'About', 'bn' => ''], 'slug' => 'about']);
    $section = CmsSection::create(['page_id' => $page->id, 'name' => 'Our Story', 'sort_order' => 0, 'status' => 'active', 'cards' => [['title' => 'Hello', 'description' => 'We are a store.']]]);
    $key = 'cms_section_'.$section->id;

    $this->get(siteEditorLink());
    $this->get('/about?lang=bn');
    $this->postJson('/_site-editor/save', ['key' => $key, 'row' => 0, 'field' => 'description', 'value' => 'আমরা একটি দোকান।'])->assertOk();

    expect($section->fresh()->cards[0])->toMatchArray(['description' => 'We are a store.', 'description_bn' => 'আমরা একটি দোকান।']);

    $this->get('/about?lang=bn')->assertSee('আমরা একটি দোকান।');
    $this->get('/about?lang=en')->assertSee('We are a store.')->assertDontSee('আমরা একটি দোকান।');

    // A field the card does not have, or a shared one, has no Bangla copy.
    $this->get('/about?lang=bn');
    $this->postJson('/_site-editor/row', ['key' => $key, 'row' => 0, 'values' => ['image_bn' => 'x', 'button_url_bn' => 'y', 'title_bn' => 'হ্যালো']])->assertOk();
    expect($section->fresh()->cards[0])->not->toHaveKey('image_bn')->not->toHaveKey('button_url_bn')->toHaveKey('title_bn');
});

it('shows each language its own copy of a modern slide and a portfolio role', function () {
    Language::query()->updateOrCreate(['code' => 'bn'], ['name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);
    Language::query()->updateOrCreate(['code' => 'en'], ['name' => 'English', 'native_name' => 'English', 'is_active' => true, 'is_default' => true]);

    // Modern: a hero slide.
    Setting::set('site_theme', 'modern_ecommerce');
    Themes::forget();
    $this->get(siteEditorLink());
    $slides = 'theme_modern_ecommerce_hero_slides';
    $this->postJson('/_site-editor/row', ['key' => $slides, 'row' => null, 'values' => ['title' => 'SUMMER SALE']])->assertOk();
    $this->get('/?lang=bn');
    $this->postJson('/_site-editor/save', ['key' => $slides, 'row' => 0, 'field' => 'title', 'value' => 'গ্রীষ্মের ছাড়'])->assertOk();
    expect(ThemeSettings::rows('modern_ecommerce', $slides)[0])->toMatchArray(['title' => 'SUMMER SALE', 'title_bn' => 'গ্রীষ্মের ছাড়']);
    $this->get('/?lang=bn')->assertSee('গ্রীষ্মের ছাড়');
    $this->get('/?lang=en')->assertSee('SUMMER SALE')->assertDontSee('গ্রীষ্মের ছাড়');

    // Portfolio: a project.
    Setting::set('site_theme', 'portfolio');
    Themes::forget();
    ThemeSettings::merge('portfolio', ['theme_portfolio_experiences' => [['role' => 'Hotel Booking', 'description' => 'Rooms online']]]);
    $this->get('/?lang=bn');
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_experiences', 'row' => 0, 'field' => 'role', 'value' => 'হোটেল বুকিং'])->assertOk();
    $this->get('/?lang=bn')->assertSee('হোটেল বুকিং');
    $this->get('/?lang=en')->assertSee('Hotel Booking')->assertDontSee('হোটেল বুকিং');
});

it('puts an edit pencil on each project and case study from the database, only while editing', function () {
    $project = PortfolioItem::create(['type' => 'project', 'title' => ['en' => 'Pencil Project'], 'status' => 'active']);
    $study = PortfolioItem::create(['type' => 'case_study', 'title' => ['en' => 'Pencil Study'], 'status' => 'active']);

    $this->get('/')->assertOk()
        ->assertSee('Pencil Project')
        ->assertDontSee('/portfolio/projects/'.$project->id.'/edit', false);

    $this->get(siteEditorLink());

    $this->get('/')->assertOk()
        ->assertSee(route('admin.portfolio.projects.edit', $project->id), false)
        ->assertSee(route('admin.portfolio.case-studies.edit', $study->id), false);
});

it('puts an edit pencil on each service while editing', function () {
    $service = Service::factory()->create(['status' => 'active']);

    $this->get('/')->assertOk()->assertDontSee(route('admin.services.edit', $service->id), false);

    $this->get(siteEditorLink());

    $this->get('/')->assertOk()->assertSee(route('admin.services.edit', $service->id), false);
});

it('puts edit pencils on posts, products and categories in every storefront theme while editing', function () {
    $post = Post::factory()->published()->create();
    pairPageFor($post, 'post', 'pencil-post', User::factory()->create()->id);
    $product = Product::factory()->published()->create();
    pairPageFor($product, 'product', 'pencil-product', User::factory()->create()->id);

    $missing = [];

    foreach (['classic_ecommerce', 'modern_ecommerce', 'news', 'video', 'company', 'portfolio'] as $theme) {
        Setting::set('site_theme', $theme);
        Themes::forget();

        $this->get(siteEditorLink());
        $html = $this->get('/blog')->getContent();

        $missing[] = str_contains($html, route('admin.posts.edit', $post->id)) ? null : $theme;
    }

    foreach (['classic_ecommerce', 'modern_ecommerce'] as $theme) {
        Setting::set('site_theme', $theme);
        Themes::forget();
        $this->get(siteEditorLink());

        $shop = $this->get('/shop')->getContent();
        $missing[] = str_contains($shop, route('admin.products.edit', $product->id)) ? null : 'shop:'.$theme;

        // These cards have the wishlist heart in the top-right corner: the pencil sits below it.
        $missing[] = str_contains($shop, 'top:56px;right:12px') ? null : 'below-heart:'.$theme;
    }

    expect(array_filter($missing))->toBe([]);
});

it('lets the editor bar switch the jet and the rockets on and off separately for the whole site', function () {
    $this->get('/')->assertOk()->assertSee('data-pf-plane', false)->assertSee('data-pf-jet="1"', false)->assertSee('data-pf-rockets="1"', false);

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()
        ->assertSee('data-cw-toggle="theme_portfolio_jet"', false)
        ->assertSee('data-cw-toggle="theme_portfolio_rockets"', false);

    // Only "1" and "0" are accepted, and only for a switch the theme declares.
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_jet', 'value' => 'maybe'])->assertStatus(422);
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_undeclared', 'value' => '0'])->assertStatus(422);

    // Jet off, rockets still on: visitors get the cursor and rockets, no jet.
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_jet', 'value' => '0'])->assertOk();
    auth()->logout();
    $this->flushSession();
    $this->get('/')->assertOk()->assertSee('data-pf-jet="0"', false)->assertSee('data-pf-rockets="1"', false);

    // Rockets off too: nothing is rendered at all.
    $this->get(siteEditorLink());
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_rockets', 'value' => '0'])->assertOk();
    auth()->logout();
    $this->flushSession();
    $this->get('/')->assertOk()->assertDontSee('data-pf-plane', false);

    // Jet back on, rockets off.
    $this->get(siteEditorLink());
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_jet', 'value' => '1'])->assertOk();
    $this->get('/')->assertOk()->assertSee('data-pf-jet="1"', false)->assertSee('data-pf-rockets="0"', false);
});

it('refuses to flip the switch outside an editing session', function () {
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_jet', 'value' => '0'])->assertForbidden();
});

it('lets the editor bar hide the header logo and the site name separately', function () {
    $this->get(siteEditorLink());
    $this->get('/')->assertOk()
        ->assertSee('data-cw-toggle="theme_portfolio_logo"', false)
        ->assertSee('data-cw-toggle="theme_portfolio_brand_text"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_brand_text', 'value' => '0'])->assertOk();
    auth()->logout();
    $this->flushSession();
    $this->get('/')->assertOk()->assertSee('text-base font-bold tracking-tight sr-only', false);
});

it('offers the logo and site name switches in every theme', function (string $theme) {
    Setting::set('site_theme', $theme);
    Setting::set('site_icon', '/img/test-logo.png');
    Themes::forget();

    $this->get(siteEditorLink());
    $this->get('/')->assertOk()
        ->assertSee('data-cw-toggle="theme_'.$theme.'_logo"', false)
        ->assertSee('/img/test-logo.png', false);

    // The default theme's home is a login card: a logo and no site name, so only the logo switch applies.
    if ($theme === 'default') {
        $this->get('/')->assertDontSee('data-cw-toggle="theme_default_brand_text"', false);
        $this->postJson('/_site-editor/save', ['key' => 'theme_default_logo', 'value' => '0'])->assertOk();
        $this->get('/')->assertDontSee('src="/img/test-logo.png"', false);

        return;
    }

    $this->get('/')->assertSee('data-cw-toggle="theme_'.$theme.'_brand_text"', false);

    // The footer may repeat the logo, so the header's own copy is what must go.
    $before = substr_count($this->get('/')->getContent(), 'src="/img/test-logo.png"');
    $this->postJson('/_site-editor/save', ['key' => 'theme_'.$theme.'_logo', 'value' => '0'])->assertOk();
    $after = substr_count($this->get('/')->getContent(), 'src="/img/test-logo.png"');
    expect($after)->toBe($before - 1);
})->with(['classic_ecommerce', 'modern_ecommerce', 'company', 'default', 'news', 'video', 'portfolio']);
