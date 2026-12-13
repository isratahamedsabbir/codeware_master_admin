<?php

use App\Support\ThemeSettings;

it('resets a theme to the settings theme.json ships with', function () {
    $dir = sys_get_temp_dir().'/theme-reset-'.uniqid();
    ThemeSettings::useOverlayPath($dir);

    try {
        $default = ThemeSettings::get('classic_ecommerce', 'primary_color');
        ThemeSettings::merge('classic_ecommerce', ['theme_classic_ecommerce_primary_color' => '#123456']);
        expect(ThemeSettings::get('classic_ecommerce', 'primary_color'))->toBe('#123456');

        expect(ThemeSettings::resetToDefaults('classic_ecommerce'))->toBeTrue()
            ->and(ThemeSettings::get('classic_ecommerce', 'primary_color'))->toBe($default)
            ->and(is_file($dir.'/classic_ecommerce.json'))->toBeTrue();
    } finally {
        File::deleteDirectory($dir);
        ThemeSettings::useOverlayPath(null);
    }
});
