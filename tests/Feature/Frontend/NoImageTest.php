<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Blade;

it('stands the site icon in for a missing picture', function () {
    Setting::set('site_icon', '/storage/my-icon.png');

    expect(Blade::render('<x-storefront.no-image class="h-8 w-8" />'))
        ->toContain('src="/storage/my-icon.png"')
        ->toContain('h-8 w-8');
});

it('falls back to a plain box while no site icon is set', function () {
    Setting::set('site_icon', '');

    expect(Blade::render('<x-storefront.no-image class="h-8 w-8" />'))
        ->toContain('<svg')
        ->not->toContain('<img');
});
