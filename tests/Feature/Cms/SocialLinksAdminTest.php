<?php

use App\Livewire\Admin\Social\Index as SocialIndex;
use App\Models\SocialLink;
use App\Models\User;
use App\Support\SocialPlatforms;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SocialLinkSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('seeder creates the default social link rows', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    foreach (['facebook', 'twitter', 'instagram', 'youtube', 'linkedin', 'tiktok', 'whatsapp'] as $platform) {
        expect(SocialLink::where('platform', $platform)->exists())->toBeTrue();
    }
});

it('renders the social links screen', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->assertStatus(200)
        ->assertSee('Facebook')
        ->assertSee('Instagram')
        ->assertSee('YouTube')
        ->assertSee('LinkedIn')
        ->assertSee('WhatsApp');
});

it('is reachable at its own admin route', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    $this->get(route('admin.social'))->assertOk();
});

it('saves social link urls through the form', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->set('links.0.url', 'https://facebook.com/codeware')
        ->call('saveLink', 0)
        ->assertHasNoErrors();

    expect(SocialLink::where('platform', 'facebook')->value('url'))->toBe('https://facebook.com/codeware');
});

it('busts the public urls cache after saving, even though the save is a mass query-builder update that skips Eloquent events', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    // Warm the cache first, same as a visitor hitting the public settings API
    // before the admin fills anything in — this is what exposed the bug: a
    // stale empty result cached forever because save() never busted it.
    expect(SocialLink::urlsCached()->get('facebook'))->toBeNull();

    Livewire::test(SocialIndex::class)
        ->set('links.0.url', 'https://facebook.com/codeware')
        ->call('saveLink', 0);

    expect(SocialLink::urlsCached()->get('facebook'))->toBe('https://facebook.com/codeware');
});

it('exposes saved urls through SocialLink::url()', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    SocialLink::where('platform', 'facebook')->update(['url' => 'https://facebook.com/codeware']);

    expect(SocialLink::url('facebook'))->toBe('https://facebook.com/codeware')
        ->and(SocialLink::url('twitter'))->toBeNull();
});

it('adds a custom social link dynamically', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->call('addLink')
        ->set('links.7.platform', 'Discord')
        ->set('links.7.label', 'Discord')
        ->set('links.7.url', 'https://discord.gg/codeware')
        ->call('saveLink', 7)
        ->assertHasNoErrors();

    expect(SocialLink::where('platform', 'discord')->value('url'))->toBe('https://discord.gg/codeware')
        ->and(SocialLink::url('discord'))->toBe('https://discord.gg/codeware')
        ->and(SocialLink::url('facebook'))->toBeNull();
});

it('removes a social link at once', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->call('removeLink', 0)
        ->assertHasNoErrors();

    expect(SocialLink::where('platform', 'facebook')->exists())->toBeFalse()
        ->and(SocialLink::url('facebook'))->toBeNull();
});

it('does not store a new card without a name', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->call('addLink')
        ->call('saveLink', 7)
        ->assertHasErrors('links.7.platform')
        ->call('removeLink', 7)
        ->assertHasNoErrors();

    expect(SocialLink::count())->toBe(7);
});

it('saves only the card whose button was pressed', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->set('links.0.url', 'not finished')
        ->set('links.1.url', 'https://x.com/codeware')
        ->call('saveLink', 1)
        ->assertHasNoErrors()
        ->assertSet('links.0.url', 'not finished');

    expect(SocialLink::url('twitter'))->toBe('https://x.com/codeware')
        ->and(SocialLink::where('platform', 'facebook')->value('url'))->toBe('');
});

it('blocks staff from the social links screen', function () {
    $this->seed(RolePermissionSeeder::class);
    $staff = User::factory()->create();
    $staff->assignRole('staff');

    $this->actingAs($staff)->get(route('admin.social'))->assertForbidden();
});

it('tidies what was typed into working links', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->set('links.0.url', ' facebook.com/codeware ')
        ->set('links.6.url', '+880 1712-345678')
        ->call('saveLink', 0)
        ->call('saveLink', 6)
        ->assertHasNoErrors();

    expect(SocialLink::url('facebook'))->toBe('https://facebook.com/codeware')
        ->and(SocialLink::where('platform', 'whatsapp')->value('url'))->toBe('+8801712345678')
        ->and(SocialLink::url('whatsapp'))->toBe('https://wa.me/8801712345678');
});

it('refuses a value that is not a link and does not save it', function (int $row, string $value) {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->set("links.{$row}.url", $value)
        ->call('saveLink', $row)
        ->assertHasErrors("links.{$row}.url");

    expect(SocialLink::urlsCached()->all())->toBe([]);
})->with([
    'script' => [0, 'javascript:alert(1)'],
    'username' => [2, '@codeware'],
    'markup' => [0, 'https://a.com/"><script>'],
    'whatsapp without country code' => [6, '01712345678'],
]);

it('never prints an unsafe address that is already stored', function () {
    SocialLink::create(['platform' => 'facebook', 'label' => 'Facebook', 'url' => 'javascript:alert(1)']);

    expect(SocialLink::url('facebook'))->toBeNull();
});

it('asks for a name and refuses a platform twice', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);

    Livewire::test(SocialIndex::class)
        ->call('addLink')->set('links.7.platform', 'X')->set('links.7.url', 'https://x.com/a')
        ->call('addLink')->set('links.8.url', 'https://discord.gg/a')
        ->call('saveLink', 7)
        ->call('saveLink', 8)
        ->assertHasErrors(['links.7.platform', 'links.8.platform']);

    expect(SocialLink::count())->toBe(7);
});

it('shows brand marks, and the initial of an unknown platform', function () {
    $this->artisan('db:seed', ['--class' => SocialLinkSeeder::class]);
    SocialLink::create(['platform' => 'discord', 'label' => 'Discord', 'url' => '', 'sort_order' => 9]);

    Livewire::test(SocialIndex::class)
        ->assertSeeHtml(SocialPlatforms::ALL['facebook']['icon'])
        ->assertSee('Number')
        ->assertSee('Discord');
});
