<?php

use App\Livewire\Admin\ThemeSettings\Index;
use App\Models\Setting;
use App\Models\User;
use App\Support\Themes;
use App\Support\ThemeSettings;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

/*
 * The "company" theme: a one-page company site. Sections come from the theme's own
 * settings and hide themselves when empty; /about or /shop are its own 404.
 */

beforeEach(function () {
    Setting::set('site_theme', 'company');
    Themes::forget();
});

it('is installed next to the personal portfolio, each under its own name', function () {
    expect(Themes::isInstalled('company'))->toBeTrue()
        ->and(Themes::isInstalled('portfolio'))->toBeTrue()
        ->and(Themes::manifest('company')['name'])->toBe('Company Portfolio')
        ->and(Themes::manifest('portfolio')['name'])->toBe('Personal Portfolio')
        ->and(Themes::hasTemplateFor('company', 'index'))->toBeTrue()
        ->and(Themes::hasTemplateFor('company', 'blog'))->toBeTrue()
        ->and(Themes::hasTemplateFor('company', 'post'))->toBeTrue()
        ->and(Themes::hasTemplateFor('company', 'shop'))->toBeFalse();
});

it('renders a bare home page without empty section headings', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('Selected work')
        ->assertDontSee('Meet the team')
        ->assertDontSee('What our clients say')
        ->assertSee('id="contact"', false);
});

it('draws every section that has content, and links to it from the nav', function () {
    ThemeSettings::merge('company', [
        'theme_company_hero_title' => 'We build great software',
        'theme_company_hero_cta_label' => 'Get a quote',
        'theme_company_stats' => [['value' => '120+', 'label' => 'Projects delivered']],
        'theme_company_projects' => [['title' => 'Hotel booking platform', 'category' => 'Web app']],
        'theme_company_team' => [['name' => 'Rafi Ahmed', 'role' => 'CEO']],
        'theme_company_testimonials' => [['quote' => 'Delivered on time.', 'author' => 'A. Client']],
        'theme_company_cta_title' => 'Ready to start?',
    ]);

    $this->get('/')->assertOk()
        ->assertSee('We build great software')
        ->assertSee('Get a quote')
        ->assertSee('120+')
        ->assertSee('Hotel booking platform')
        ->assertSee('Rafi Ahmed')
        ->assertSee('Delivered on time.')
        ->assertSee('Ready to start?')
        ->assertSee('href="#work"', false)
        ->assertSee('href="#team"', false);
});

it('renders its own 404 for a shop URL and serves the blog', function () {
    $this->get('/shop')->assertNotFound();
    $this->get('/blog')->assertOk();
});

it('opens in Theme Settings and ships its settings forms', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(Index::class)
        ->assertSee('Company Portfolio')
        ->assertSee('Personal Portfolio');

    expect(Themes::hasSettings('company'))->toBeTrue()
        ->and(is_file(Themes::path().'/company/page-settings.blade.php'))->toBeTrue();
});
