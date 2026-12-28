<?php

use App\Models\Setting;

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
