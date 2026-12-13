<?php

use App\Support\Themes;

it('knows which pages a theme has', function () {
    expect(Themes::hasPage('about', 'classic_ecommerce'))->toBeTrue()
        ->and(Themes::hasPage('home', 'default'))->toBeTrue()
        ->and(Themes::hasPage('about', 'default'))->toBeFalse()
        ->and(Themes::hasPage('pricing', 'classic_ecommerce'))->toBeFalse();
});
