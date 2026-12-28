<?php

use App\Livewire\Admin\ThemeSettings\Edit;
use App\Livewire\Admin\ThemeSettings\Editor;
use App\Livewire\Admin\ThemeSettings\Index as S;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\Themes;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

it('renders the Theme Settings screen for every theme', function (string $slug, array $globals, array $content) {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
    Page::factory()->published()->create(['title' => ['en' => 'Home', 'bn' => ''], 'slug' => 'home', 'type' => 'page']);
    Page::factory()->published()->create(['title' => ['en' => 'About us', 'bn' => ''], 'slug' => 'about', 'type' => 'page']);
    // The default theme's one page is the seeded Default page (inactive, never in the nav).
    Page::factory()->create(['title' => ['en' => 'Default', 'bn' => ''], 'slug' => 'default', 'type' => 'page', 'status' => 'inactive']);
    Setting::set('site_theme', $slug);
    Themes::forget();
    // Closed by default: the settings live in the dialog a card's Settings button opens.
    Livewire::test(S::class)->assertOk()->assertDontSee('settings.theme_', false);

    // The global look on the theme's own screen…
    $look = Livewire::test(Edit::class, ['slug' => $slug])->assertOk()->assertSee('Theme Settings');
    foreach ($globals as $t) {
        $look->assertSee($t, false);
    }
    $look->call('save')->assertHasNoErrors();

    // …and the content of its home page in the site editor.
    $editor = Livewire::test(Editor::class, ['slug' => $slug])->assertOk();
    foreach ($content as $t) {
        $editor->assertSee($t, false);
    }
    $editor->call('save')->assertHasNoErrors();
})->with([
    'classic' => ['classic_ecommerce', ['theme_classic_ecommerce_header_bg_color'], ['Add slide']],
    'default' => ['default', ['theme_default_font'], ['settings.theme_default_intro_heading']],
    'portfolio' => ['portfolio', ['theme_portfolio_font'], ['theme_portfolio_stats']],
    'modern' => ['modern_ecommerce', ['theme_modern_ecommerce_accent_color'], []],
    'news' => ['news', ['theme_news_tagline'], []],
]);
