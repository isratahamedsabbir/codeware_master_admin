<?php

use App\Livewire\Admin\Logs\Index;
use App\Models\Feature;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->logPath = storage_path('logs/zz-test-viewer.log');
    file_put_contents($this->logPath, "[2026-11-22 10:00:00] testing.ERROR: Boom happened {\"a\":1}\n#0 stack line one\n#1 stack line two\n[2026-11-22 10:01:00] testing.INFO: All fine\n");
});

afterEach(function () {
    @unlink($this->logPath);
});

it('lets an admin read parsed log entries and filter by level', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('view', 'zz-test-viewer.log')
        ->assertSee('Boom happened')
        ->assertSee('All fine')
        ->set('level', 'error')
        ->assertSee('Boom happened')
        ->assertDontSee('All fine');
});

it('keeps staff out', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.logs'))
        ->assertForbidden();
});

it('only touches files that are really in the logs folder', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->set('file', '../../.env')
        ->call('delete')
        ->call('confirmDelete', '../../.env')
        ->call('delete');

    expect(file_exists(base_path('.env')))->toBeTrue();
});

it('shows structured order-log lines as an event with its details, and is not behind Developer Tools', function () {
    file_put_contents($this->logPath, "[2026-11-22 10:00:00] testing.INFO: order.placed {\"order_number\":\"ORD-XYZ1\",\"email\":\"jane@example.com\",\"trx_id\":\"TRX42\"}\n");

    Feature::updateOrCreate(['key' => 'env'], ['label' => 'Developer Tools', 'is_enabled' => false]);
    Cache::flush();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.logs'))->assertOk();

    Livewire::actingAs($admin)->test(Index::class)->call('view', 'zz-test-viewer.log')
        ->assertSee('order.placed')->assertSee('ORD-XYZ1')->assertSee('jane@example.com')->assertSee('TRX42');
});

it('lists the log files, not their entries, until one is opened', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->assertSee('zz-test-viewer.log')
        ->assertDontSee('Boom happened')
        ->call('view', 'zz-test-viewer.log')
        ->assertSee('Boom happened');
});

it('deletes a log file only after it is picked from the real listing', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('confirmDelete', 'zz-test-viewer.log')
        ->call('delete');

    expect(file_exists($this->logPath))->toBeFalse();
});

it('finds log files and entries by date', function () {
    $other = storage_path('logs/zz-test-2020-01-05.log');
    file_put_contents($other, "[2020-01-05 09:00:00] testing.INFO: Old day entry\n");

    $page = Livewire::actingAs(User::factory()->admin()->create())->test(Index::class)
        ->assertSee('zz-test-2020-01-05.log')->assertSee('zz-test-viewer.log')
        ->set('dateFrom', '2020-01-01')->set('dateTo', '2020-01-31')
        ->assertSee('zz-test-2020-01-05.log')->assertDontSee('zz-test-viewer.log')
        ->set('dateFrom', '2026-11-22')->set('dateTo', '2026-11-22')
        ->assertDontSee('zz-test-2020-01-05.log')
        ->call('view', 'zz-test-viewer.log')->assertSee('Boom happened')
        ->set('dateFrom', '2026-11-23')->set('dateTo', '')
        ->assertDontSee('Boom happened')
        ->call('clearDates')->assertSet('dateFrom', '');

    @unlink($other);
});
