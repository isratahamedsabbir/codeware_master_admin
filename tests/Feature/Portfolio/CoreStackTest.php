<?php

use App\Models\Setting;
use App\Support\SiteEditor;
use App\Support\ThemeSettings;

beforeEach(fn () => Setting::set('site_theme', 'portfolio'));

it('shows the core stack list in place of the first skills once one is saved', function () {
    ThemeSettings::merge('portfolio', ['theme_portfolio_core_stack' => [['name' => 'Elixir', 'icon' => '']]]);

    $this->get('/')->assertOk()->assertSee('Elixir');
});

it('lets the on-site editor add to and edit the core stack', function () {
    ThemeSettings::merge('portfolio', ['theme_portfolio_core_stack' => [['name' => 'Elixir', 'icon' => '']]]);
    app('config')->set('app.locale', 'en');
    Setting::set('site_theme', 'portfolio');

    expect(SiteEditor::saveRow('theme_portfolio_core_stack', null, ['name' => 'Zig', 'icon' => ''], false))->toBeTrue()
        ->and(SiteEditor::save('theme_portfolio_core_stack', 0, 'name', 'Erlang'))->not->toBeNull()
        ->and(array_column(ThemeSettings::rows('portfolio', 'theme_portfolio_core_stack'), 'name'))->toBe(['Erlang', 'Zig']);
});
