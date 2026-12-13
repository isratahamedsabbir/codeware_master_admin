<?php

use App\Models\Advertisement;
use App\Models\Page;
use App\Models\Setting;
use App\Support\HomeAdSlots;
use App\Support\SiteEditor;
use App\Support\Themes;

/*
 * Advertisement banners picked on the page: clicking a banner slot in the on-site
 * editor lists the ads added in the admin, and the choice fills that slot.
 */

beforeEach(function () {
    Page::factory()->published()->create(['title' => ['en' => 'Home', 'bn' => ''], 'slug' => 'home', 'sort_order' => 0]);
    Setting::set('site_theme', 'classic_ecommerce');
    Themes::forget();
    HomeAdSlots::forget();
});

it('lets only the editor list the ads and place one', function () {
    $this->getJson('/_site-editor/ads')->assertForbidden();
    $this->postJson('/_site-editor/ad', ['slot' => 0, 'ad' => null])->assertForbidden();
});

it('lists every ad added in the admin, marking the ones not running', function () {
    $live = Advertisement::factory()->create(['name' => 'Live']);
    $old = Advertisement::factory()->create(['name' => 'Old', 'valid_until' => now()->subDay()]);

    $this->get(SiteEditor::enterUrl());

    $ads = collect($this->getJson('/_site-editor/ads')->assertOk()->json('ads'))->keyBy('id');

    expect($ads[$live->id]['running'])->toBeTrue()
        ->and($ads[$old->id]['running'])->toBeFalse();
});

it('fills the ads in order until one is picked, then only changes the picked slot', function () {
    [$a, $b, $c] = [
        Advertisement::factory()->create(['name' => 'A']),
        Advertisement::factory()->create(['name' => 'B']),
        Advertisement::factory()->create(['name' => 'C']),
    ];

    expect(array_map(fn ($ad) => $ad->id, HomeAdSlots::filled()))->toBe([$a->id, $b->id, $c->id]);

    $this->get(SiteEditor::enterUrl());
    $this->postJson('/_site-editor/ad', ['slot' => 1, 'ad' => $c->id])->assertOk();

    expect(array_map(fn ($ad) => $ad->id, HomeAdSlots::filled()))->toBe([0 => $a->id, 1 => $c->id, 2 => $c->id]);

    $this->postJson('/_site-editor/ad', ['slot' => 0, 'ad' => null])->assertOk();
    HomeAdSlots::forget();

    expect(array_keys(HomeAdSlots::filled()))->toBe([1, 2]);
});

it('refuses an ad that is not running', function () {
    $old = Advertisement::factory()->create(['valid_until' => now()->subDay()]);
    $this->get(SiteEditor::enterUrl());

    $this->postJson('/_site-editor/ad', ['slot' => 0, 'ad' => $old->id])->assertStatus(422);
});

it('shows an editor an empty banner slot to click, and a visitor nothing', function () {
    $this->get('/')->assertOk()->assertDontSee('data-edit-ad', false);

    $this->get(SiteEditor::enterUrl());
    $this->get('/')->assertOk()->assertSee('data-edit-ad="0"', false);
});

it('picks the product page ad separately from the home banners', function () {
    $a = Advertisement::factory()->create(['name' => 'A']);
    $b = Advertisement::factory()->create(['name' => 'B']);

    expect(HomeAdSlots::productAd()->id)->toBe($a->id);

    $this->get(SiteEditor::enterUrl());
    $this->postJson('/_site-editor/ad', ['slot' => HomeAdSlots::PRODUCT_SLOT, 'ad' => $b->id])->assertOk();
    expect(HomeAdSlots::productAd()->id)->toBe($b->id)
        ->and(HomeAdSlots::manual())->toBeNull();

    $this->postJson('/_site-editor/ad', ['slot' => HomeAdSlots::PRODUCT_SLOT, 'ad' => null])->assertOk();
    expect(HomeAdSlots::productAd())->toBeNull();
});
