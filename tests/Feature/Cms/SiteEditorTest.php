<?php

use App\Livewire\Admin\ThemeSettings\Editor;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteEditor;
use App\Support\Themes;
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
    $this->get(SiteEditor::enterUrl())->assertRedirect('/');

    $this->get('/')->assertOk()->assertSee('cw-site-editor', false)->assertSee('cw-se-edit', false);

    $this->get('/_site-editor/exit')->assertRedirect();
    $this->get('/')->assertDontSee('cw-site-editor', false);
});

it('mints the entry link only for an admin', function () {
    $this->seed(RolePermissionSeeder::class);
    config(['security.require_admin_mfa' => false]);

    $url = route('admin.theme-settings.design', 'portfolio');

    $this->get($url)->assertRedirect();
    expect($this->get($url)->headers->get('Location'))->not->toContain('/_site-editor/enter');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->withSession(['mfa.enrolment_skipped.'.\App\Support\Mfa::AUDIENCE_ADMIN => $admin->id]);
    $this->get($url)->assertRedirectContains('/_site-editor/enter');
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

    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertSee('data-edit="theme_portfolio_hero_title"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_hero_title', 'value' => '  Backend Engineer '])
        ->assertOk();
    expect(\App\Support\ThemeSettings::text('portfolio', 'theme_portfolio_hero_title'))->toBe('Backend Engineer');

    // A key no admin form declares cannot be written from the page.
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_undeclared', 'value' => 'x'])->assertStatus(422);
    $this->postJson('/_site-editor/save', ['key' => 'site_name', 'value' => 'x'])->assertStatus(422);
});

it('writes a list field back to the row it was rendered from', function () {
    \App\Support\ThemeSettings::merge('portfolio', ['theme_portfolio_projects' => [
        ['title' => '', 'description' => 'blank-titled, hidden'],
        ['title' => 'Shop', 'description' => 'Old'],
    ]]);

    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertSee('data-edit="theme_portfolio_projects|1|description"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_projects', 'row' => 1, 'field' => 'description', 'value' => 'New'])->assertOk();

    expect(\App\Support\ThemeSettings::rows('portfolio', 'theme_portfolio_projects')[1]['description'])->toBe('New');
});

it('refuses an in-place save outside an editing session', function () {
    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_hero_title', 'value' => 'x'])->assertForbidden();
});

it('adds, edits and deletes a list row from the page, within the form-declared limit', function () {
    \App\Support\ThemeSettings::merge('portfolio', ['theme_portfolio_projects' => [['title' => 'One', 'description' => 'a']]]);

    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertSee('data-edit-list="theme_portfolio_projects"', false)->assertSee('data-edit-row="0"', false);

    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_projects', 'values' => ['title' => 'Two', 'tech' => 'Laravel']])->assertOk();
    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_projects', 'row' => 0, 'values' => ['title' => 'One!']])->assertOk();

    $rows = \App\Support\ThemeSettings::rows('portfolio', 'theme_portfolio_projects');
    expect($rows)->toHaveCount(2)->and($rows[0]['title'])->toBe('One!')->and($rows[0]['description'])->toBe('a')->and($rows[1]['tech'])->toBe('Laravel');

    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_projects', 'row' => 0, 'delete' => true])->assertOk();
    expect(\App\Support\ThemeSettings::rows('portfolio', 'theme_portfolio_projects'))->toHaveCount(1);

    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_undeclared', 'values' => ['title' => 'x']])->assertStatus(422);
});

it('refuses list changes outside an editing session', function () {
    $this->postJson('/_site-editor/row', ['key' => 'theme_portfolio_projects', 'values' => ['title' => 'x']])->assertForbidden();
});

it('lets the hero photo be replaced with a Media Library image', function () {
    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertSee('data-edit-image="theme_portfolio_photo"', false)
        ->assertSee('site-editor\\/media-picker', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_photo', 'value' => '/storage/media/me.jpg'])->assertOk();
    expect(\App\Support\ThemeSettings::text('portfolio', 'theme_portfolio_photo'))->toBe('/storage/media/me.jpg');
});

it('makes the footer text editable and renders what was saved', function () {
    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertSee('data-edit="theme_portfolio_footer_copyright"', false)->assertSee('data-edit="theme_portfolio_footer_about"', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_footer_copyright', 'value' => '© {year} {name} — built in Dhaka'])->assertOk();
    $this->get('/')->assertSee('built in Dhaka');
});

it('serves the Media Library picker page to an admin, frameable by the site', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->withSession(['mfa.enrolment_skipped.'.\App\Support\Mfa::AUDIENCE_ADMIN => $admin->id]);

    $res = $this->get(route('admin.site-editor.media-picker'))->assertOk();

    expect($res->headers->has('X-Frame-Options'))->toBeFalse()
        ->and((string) $res->headers->get('Content-Security-Policy').(string) $res->headers->get('Content-Security-Policy-Report-Only'))->toContain('frame-ancestors');
});

it('makes each tech chip and a "+ tag" target editable while editing', function () {
    \App\Support\ThemeSettings::merge('portfolio', ['theme_portfolio_projects' => [['title' => 'Shop', 'tech' => 'Laravel, MySQL']]]);

    $this->get('/')->assertDontSee('data-edit-tags', false);

    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertSee('data-edit-tags="theme_portfolio_projects|0|tech"', false)->assertSee('data-edit-tag', false);

    $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_projects', 'row' => 0, 'field' => 'tech', 'value' => 'Laravel, Redis, New tag'])->assertOk();
    expect(\App\Support\ThemeSettings::rows('portfolio', 'theme_portfolio_projects')[0]['tech'])->toBe('Laravel, Redis, New tag');
});

it('makes each section heading editable and renders a saved one', function () {
    $this->get('/')->assertDontSee('theme_portfolio_section_projects_title', false);

    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertSee('data-edit="theme_portfolio_section_projects_title"', false)->assertSee('Featured projects');

    foreach (['eyebrow', 'title', 'subtitle'] as $part) {
        $this->postJson('/_site-editor/save', ['key' => 'theme_portfolio_section_projects_'.$part, 'value' => "Custom {$part}"])->assertOk();
    }

    $this->get('/')->assertSee('Custom title')->assertSee('Custom subtitle')->assertSee('Custom eyebrow')->assertDontSee('Featured projects');
});

it('keeps a list intact when a section heading is saved beside it', function () {
    // Page-group settings nest on their first word: a heading key must not share it with a list.
    \App\Support\ThemeSettings::merge('portfolio', ['theme_portfolio_projects' => [['title' => 'Keep me']], 'theme_portfolio_section_projects_title' => 'My work']);

    expect(\App\Support\ThemeSettings::rows('portfolio', 'theme_portfolio_projects')[0]['title'])->toBe('Keep me')
        ->and(\App\Support\ThemeSettings::text('portfolio', 'theme_portfolio_section_projects_title'))->toBe('My work');
});
