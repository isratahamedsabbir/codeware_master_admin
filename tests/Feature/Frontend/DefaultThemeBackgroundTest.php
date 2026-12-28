<?php

use App\Models\Setting;
use App\Support\ThemeSettings;

it('covers the whole default theme page with the uploaded background', function () {
    Setting::set('site_theme', 'default');

    $this->get('/')->assertOk()->assertDontSee('overflow-y-auto! auth-custom-bg', false);

    ThemeSettings::merge('default', ['theme_default_bg_image' => '/storage/theme-uploads/bg.jpg']);

    foreach (['/', route('admin.login')] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('overflow-y-auto! auth-custom-bg', false)
            ->assertSee("url('/storage/theme-uploads/bg.jpg')", false);
    }
});
