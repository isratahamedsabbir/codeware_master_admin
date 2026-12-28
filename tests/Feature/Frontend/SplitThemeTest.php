<?php

use App\Models\Setting;
use App\Support\ThemeSettings;

it('shows the split design on the home page and the panel login screens', function () {
    Setting::set('site_theme', 'split');

    $this->get('/')->assertOk()->assertSee('split-auth')->assertSee(route('admin.login'));

    foreach (['admin.login', 'dealer.login', 'delivery.login'] as $route) {
        $this->get(route($route))->assertOk()->assertSee('split-auth')->assertSee('wire:submit', false);
    }
});

it('leaves the login screens alone on other themes', function () {
    Setting::set('site_theme', 'default');

    $this->get(route('admin.login'))->assertOk()->assertDontSee('split-auth');
});

it('hides the logo and site name when the editor switches are off', function () {
    Setting::set('site_theme', 'split');
    Setting::set('site_icon', '/logo-probe.png');
    ThemeSettings::merge('split', ['theme_split_logo' => '0', 'theme_split_brand_text' => '0']);

    $this->get('/')->assertOk()->assertDontSee('src="/logo-probe.png" alt', false)->assertSee('text-white sr-only', false);
});

it('can put the form on the right', function () {
    Setting::set('site_theme', 'split');

    $this->get('/')->assertDontSee('lg:order-last', false);

    ThemeSettings::merge('split', ['theme_split_form_right' => '1']);

    $this->get('/')->assertSee('lg:order-last', false);
});

it('covers the side panel with the uploaded background image', function () {
    Setting::set('site_theme', 'split');

    $this->get('/')->assertSee('illustration.svg');

    ThemeSettings::merge('split', ['theme_split_art_image' => '/storage/theme-uploads/side.jpg']);

    $this->get('/')
        ->assertSee("url('/storage/theme-uploads/side.jpg')", false)
        ->assertDontSee('illustration.svg');
});
