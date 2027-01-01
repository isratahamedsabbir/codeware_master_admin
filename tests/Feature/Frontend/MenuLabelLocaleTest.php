<?php

use App\Models\Language;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Support\Frontend;

beforeEach(function () {
    Language::query()->updateOrCreate(['code' => 'en'], ['name' => 'English', 'native_name' => 'English', 'is_active' => true, 'is_default' => true]);
    Language::query()->updateOrCreate(['code' => 'bn'], ['name' => 'Bengali', 'native_name' => 'বাংলা', 'is_active' => true]);
    Setting::set('site_theme', 'classic_ecommerce');

    foreach (['/' => 'Home', '/about' => 'About Us'] as $url => $label) {
        MenuItem::create(['group' => 'frontend', 'label' => $label, 'url' => $url, 'is_active' => true]);
    }

    $this->home = Page::factory()->published()->create(['type' => 'page', 'slug' => 'home', 'title' => ['en' => 'Welcome', 'bn' => 'হোম']]);
    Page::factory()->published()->create(['type' => 'page', 'slug' => 'about', 'title' => ['en' => 'About', 'bn' => '']]);
});

it('shows a menu link under its page title in another language', function () {
    app()->setLocale('bn');

    // A page with no Bangla title keeps the label as typed.
    expect(Frontend::menuItems()->pluck('label')->all())->toBe(['হোম', 'About Us']);
});

it('leaves links to other sites and page sections alone', function () {
    MenuItem::query()->delete();
    MenuItem::create(['group' => 'frontend', 'label' => 'Partner', 'url' => 'https://example.com', 'is_active' => true]);
    MenuItem::create(['group' => 'frontend', 'label' => 'Our journey', 'url' => '#projects', 'is_active' => true]);
    app()->setLocale('bn');

    expect(Frontend::menuItems()->pluck('label')->all())->toBe(['Partner', 'Our journey']);
});

it('keeps the typed label in the primary language', function () {
    app()->setLocale('en');

    expect(Frontend::menuItems()->pluck('label')->all())->toBe(['Home', 'About Us']);
});

it('picks up a changed page title straight away', function () {
    app()->setLocale('bn');
    Frontend::menuItems();

    $this->home->update(['title' => ['en' => 'Welcome', 'bn' => 'প্রচ্ছদ']]);

    expect(Frontend::menuItems()->first()->label)->toBe('প্রচ্ছদ');
});
