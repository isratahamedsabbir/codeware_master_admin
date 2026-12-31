<?php

use App\Livewire\Admin\DataTransfers\Tray;
use App\Models\Contact;
use App\Models\DataTransfer;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('queues an export and lets only its owner download the file', function () {
    $contact = Contact::factory()->create(['full_name' => '=HYPERLINK("x")']);

    $this->getJson(route('admin.contacts.export', ['ids' => [$contact->id]]))->assertStatus(202);

    $transfer = DataTransfer::sole();

    expect($transfer->status)->toBe('done')
        ->and($transfer->processed_rows)->toBe(1)
        ->and($this->admin->notifications()->get()->pluck('data.title'))->toContain('Contacts export ready')
        ->and($this->get($transfer->downloadUrl())->assertOk()->streamedContent())->toContain("'=HYPERLINK");

    $this->actingAs(User::factory()->admin()->create())->get($transfer->downloadUrl())->assertNotFound();
});

it('downloads a watched export from the tray once it is ready', function () {
    $this->getJson(route('admin.contacts.export'))->assertStatus(202);

    Livewire::test(Tray::class)
        ->call('watch', DataTransfer::sole()->id)
        ->assertDispatched('download-file')
        ->assertSet('watching', []);
});

it('prunes old transfers together with their files', function () {
    $this->getJson(route('admin.contacts.export'));
    $path = DataTransfer::sole()->file_path;

    $this->travel(DataTransfer::KEEP_DAYS + 1)->days();
    $this->artisan('model:prune', ['--model' => [DataTransfer::class]]);

    expect(DataTransfer::count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});
