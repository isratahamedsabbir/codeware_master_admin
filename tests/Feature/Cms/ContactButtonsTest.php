<?php

use App\Livewire\Admin\ThemeSettings\Index;
use App\Models\Setting;
use App\Models\User;
use App\Support\ContactButtons;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

it('cleans what an admin types into each channel', function () {
    expect(ContactButtons::sanitize('contact_whatsapp', ' +880 1712-345 678 '))->toBe('+8801712345678')
        ->and(ContactButtons::sanitize('contact_phone', '(017) 12345678'))->toBe('01712345678')
        ->and(ContactButtons::sanitize('contact_telegram', 'https://t.me/@my_user/'))->toBe('my_user')
        ->and(ContactButtons::sanitize('contact_messenger', 'https://m.me/my.page'))->toBe('my.page')
        ->and(ContactButtons::sanitize('contact_email', ' Hello@Example.COM '))->toBe('hello@example.com')
        ->and(ContactButtons::sanitize('contact_buttons_position', 'middle'))->toBe('right');
});

it('builds only safe links, and nothing while the feature is off', function () {
    Setting::set('contact_whatsapp', '+8801712345678');
    Setting::set('contact_whatsapp_message', 'Hi there & welcome');
    Setting::set('contact_telegram', 'javascript:alert(1)');   // not a username → dropped
    Setting::set('contact_email', 'sales@example.com');
    Setting::set('contact_phone', '+8801812345678');

    expect(ContactButtons::links())->toBe([]);

    Setting::set('contact_buttons_enabled', '1');

    $hrefs = collect(ContactButtons::links())->pluck('href', 'key');

    expect($hrefs->keys()->all())->toBe(['whatsapp', 'phone', 'email'])
        ->and($hrefs['whatsapp'])->toBe('https://wa.me/8801712345678?text=Hi%20there%20%26%20welcome')
        ->and($hrefs['phone'])->toBe('tel:+8801812345678')
        ->and($hrefs['email'])->toBe('mailto:sales@example.com');
});

it('renders the floating buttons beside the chat bubble on the storefront', function () {
    Setting::set('contact_buttons_enabled', '1');
    Setting::set('contact_buttons_position', 'left');
    Setting::set('contact_whatsapp', '+8801712345678');

    $html = view('frontend.partials._chat-widget')->render();

    expect($html)->toContain('data-contact-buttons')
        ->toContain('https://wa.me/8801712345678')
        ->toContain('left-5');

    Setting::set('contact_buttons_enabled', '0');

    expect(view('frontend.partials._chat-widget')->render())->not->toContain('data-contact-buttons');
});

it('saves a channel from Theme Settings on blur, tidied, and rejects a bad number', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(Index::class)
        ->set('settings.contact_buttons_enabled', true)
        ->set('settings.contact_telegram', 'https://t.me/codeware_ltd')
        ->assertSet('settings.contact_telegram', 'codeware_ltd')
        ->set('settings.contact_whatsapp', '+880 1712 345678')
        ->assertSet('settings.contact_whatsapp', '+8801712345678')
        ->set('settings.contact_phone', '12')
        ->assertHasErrors('settings.contact_phone');

    expect(Setting::get('contact_buttons_enabled'))->toBeTruthy()
        ->and(Setting::get('contact_telegram'))->toBe('codeware_ltd')
        ->and(Setting::get('contact_whatsapp'))->toBe('+8801712345678')
        ->and(Setting::get('contact_phone'))->toBeNull();
});
