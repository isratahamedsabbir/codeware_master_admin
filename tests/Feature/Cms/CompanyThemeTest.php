<?php

use App\Livewire\Admin\Portfolio\CaseStudiesIndex;
use App\Livewire\Admin\Portfolio\CaseStudyForm;
use App\Livewire\Admin\Portfolio\ProjectForm;
use App\Livewire\Admin\Portfolio\ProjectsIndex;
use App\Livewire\Admin\ThemeSettings\Index;
use App\Models\PortfolioItem;
use App\Models\Setting;
use App\Models\User;
use App\Support\Themes;
use App\Support\ThemeSettings;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;
use Themes\Portfolio\Database\Seeders\MenuSeeder;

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
        'theme_company_team' => [['name' => 'Rafi Ahmed', 'role' => 'CEO']],
        'theme_company_testimonials' => [['quote' => 'Delivered on time.', 'author' => 'A. Client']],
        'theme_company_cta_title' => 'Ready to start?',
    ]);

    $this->get('/')->assertOk()
        ->assertSee('We build great software')
        ->assertSee('Get a quote')
        ->assertSee('120+')
        ->assertSee('Rafi Ahmed')
        ->assertSee('Delivered on time.')
        ->assertSee('Ready to start?')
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

it('shows active projects and case studies from Admin → Portfolio, with detail pages', function () {
    $project = PortfolioItem::create([
        'type' => 'project', 'title' => ['en' => 'Hotel booking platform'], 'summary' => ['en' => 'A booking engine.'],
        'category' => 'Web app', 'client' => 'Grand Hotel', 'status' => 'active',
    ]);
    $study = PortfolioItem::create([
        'type' => 'case_study', 'title' => ['en' => 'Doubling online sales'], 'challenge' => ['en' => 'Slow checkout.'],
        'solution' => ['en' => 'A rebuilt cart.'], 'result' => ['en' => 'Sales up 2x.'], 'status' => 'active',
    ]);
    PortfolioItem::create(['type' => 'project', 'title' => ['en' => 'Hidden draft project'], 'status' => 'inactive']);

    $this->get('/')->assertOk()
        ->assertSee('Hotel booking platform')
        ->assertSee('Doubling online sales')
        ->assertDontSee('Hidden draft project')
        ->assertSee('href="#work"', false)
        ->assertSee('href="#case-studies"', false);

    $this->get('/projects')->assertOk()->assertSee('Hotel booking platform')->assertDontSee('Hidden draft project');
    $this->get('/projects/'.$project->slug)->assertOk()->assertSee('Grand Hotel');
    $this->get('/case-studies/'.$study->slug)->assertOk()->assertSee('Slow checkout.')->assertSee('Sales up 2x.');
    $this->get('/projects/'.$study->slug)->assertNotFound();
});

it('keeps the portfolio pages out of other themes', function () {
    PortfolioItem::create(['type' => 'project', 'title' => ['en' => 'Some project'], 'status' => 'active']);
    Setting::set('site_theme', 'news');
    Themes::forget();

    $this->get('/projects')->assertNotFound();
});

it('manages projects and case studies from the admin panel', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ProjectForm::class)
        ->set('title.en', 'Admin made project')
        ->set('client', 'Acme')
        ->call('save')
        ->assertHasNoErrors();

    $project = PortfolioItem::where('type', 'project')->firstOrFail();
    expect($project->status)->toBe('active')->and($project->slug)->toBe('admin-made-project');

    Livewire::test(ProjectsIndex::class)->assertSee('Admin made project')->call('toggleStatus', $project->id);
    expect($project->fresh()->status)->toBe('inactive');

    Livewire::test(CaseStudyForm::class)
        ->set('title.en', 'A case study')
        ->set('challenge.en', 'Hard problem')
        ->call('save')
        ->assertHasNoErrors();

    $study = PortfolioItem::where('type', 'case_study')->firstOrFail();
    expect($study->challenge)->toBe('Hard problem');

    // A project's screen never touches a case study.
    Livewire::test(ProjectForm::class, ['id' => $study->id])->assertStatus(404);

    Livewire::test(CaseStudiesIndex::class)->assertSee('A case study')->assertDontSee('Admin made project')
        ->call('confirmDelete', $study->id)->call('delete');
    expect(PortfolioItem::find($study->id))->toBeNull();
});

it('shows the admin-managed projects on the personal portfolio home page', function () {
    Setting::set('site_theme', 'portfolio');
    Themes::forget();

    PortfolioItem::create(['type' => 'project', 'title' => ['en' => 'Managed Clinic App'], 'summary' => ['en' => 'Booking for clinics'], 'category' => 'Healthcare', 'project_url' => 'https://example.com/clinic', 'status' => 'active']);
    PortfolioItem::create(['type' => 'project', 'title' => ['en' => 'Hidden Draft Project'], 'status' => 'inactive']);
    PortfolioItem::create(['type' => 'case_study', 'title' => ['en' => 'A Case Study Only'], 'status' => 'active']);

    $this->get('/')->assertOk()
        ->assertSee('Managed Clinic App')
        ->assertSee('Healthcare')
        ->assertSee('https://example.com/clinic', false)
        ->assertDontSee('Hidden Draft Project')
        ->assertSee('A Case Study Only'); // shown in its own Case studies section
});

it('shows active case studies, with challenge, solution and result, on the personal portfolio', function () {
    Setting::set('site_theme', 'portfolio');
    Themes::forget();

    $this->get('/')->assertOk()->assertDontSee('id="case-studies"', false);

    PortfolioItem::create(['type' => 'case_study', 'title' => ['en' => 'Halving no-shows'], 'challenge' => ['en' => 'Forgotten visits'], 'solution' => ['en' => 'SMS reminders'], 'result' => ['en' => 'Half as many gaps'], 'status' => 'active']);
    PortfolioItem::create(['type' => 'case_study', 'title' => ['en' => 'Draft study'], 'status' => 'inactive']);
    PortfolioItem::create(['type' => 'project', 'title' => ['en' => 'Plain project'], 'status' => 'active']);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('id="case-studies"')
        ->and($html)->toContain('Halving no-shows')->toContain('SMS reminders')->toContain('Half as many gaps')
        ->and($html)->not->toContain('Draft study');
});

it('draws the personal portfolio nav as an icon pill with Works and Case Studies dropdowns', function () {
    $this->seed(MenuSeeder::class);
    Setting::set('site_theme', 'portfolio');
    Themes::forget();

    PortfolioItem::create(['type' => 'project', 'title' => ['en' => 'Dropdown Project'], 'status' => 'active']);
    PortfolioItem::create(['type' => 'case_study', 'title' => ['en' => 'Dropdown Study'], 'status' => 'active']);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('pf-pill')
        ->and($html)->toContain('pf-pill-menu')
        ->and(substr_count($html, 'Dropdown Project'))->toBeGreaterThanOrEqual(2)
        ->and($html)->toContain('data-pf-nav-link="case-studies"')
        ->and($html)->toContain('Start a project');
});

it('puts the cruising plane on the personal portfolio home page only', function () {
    Setting::set('site_theme', 'portfolio');
    Themes::forget();

    $this->get('/')->assertOk()->assertSee('data-pf-plane', false);
    $this->get('/blog')->assertOk()->assertDontSee('data-pf-plane', false);
});

it('draws the product tabs, service groups, FAQ and offices of the software-company layout', function () {
    ThemeSettings::merge('company', [
        'theme_company_hero_title' => '*Smart* software <b>for</b> [Teams]',
        'theme_company_tech' => [['name' => 'Laravel', 'icon' => '/themes/company/img/tech/laravel.svg'], ['name' => 'No picture', 'icon' => '']],
        'theme_company_products' => [['name' => 'Hotel System', 'features' => 'Rooms, Guests', 'url' => '']],
        'theme_company_service_groups' => [['title' => 'Build', 'items' => "Web Development | https://example.com/web\nMobile Apps"]],
        'theme_company_faqs' => [['question' => 'How much?', 'answer' => 'It depends.'], ['question' => 'Unanswered?', 'answer' => '']],
        'theme_company_offices' => [['country' => 'Denmark', 'phone' => '+45 31 87']],
        'theme_company_products_title' => 'Our own products title',
    ]);

    $this->get('/')->assertOk()
        ->assertSee('<span class="co-grad-text">Smart</span>', false)
        ->assertSee('&lt;b&gt;for&lt;/b&gt;', false)
        ->assertSee('/themes/company/img/tech/laravel.svg', false)
        ->assertDontSee('No picture')
        ->assertSee('Our own products title')
        ->assertSee('Rooms')
        ->assertSee('href="https://example.com/web"', false)
        ->assertSee('Mobile Apps')
        ->assertSee('It depends.')
        ->assertDontSee('Unanswered?')
        ->assertSee('href="tel:+453187"', false)
        ->assertSee('href="#products"', false)
        ->assertSee('href="#services"', false);
});

it('hides the new sections while they are empty', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('id="products"', false)
        ->assertDontSee('id="services"', false)
        ->assertDontSee('id="faq"', false)
        ->assertDontSee('id="offices"', false)
        ->assertDontSee('co-orbit', false);
});

it('serves the fonts and technology logos the theme ships', function () {
    $this->get('/themes/company/fonts/manrope-latin.woff2')->assertOk()->assertHeader('Content-Type', 'font/woff2');
    $this->get('/themes/company/img/tech/react.svg')->assertOk();
});
