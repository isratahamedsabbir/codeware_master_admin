<?php

use App\Jobs\ImportCsvFile;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Models\Product;
use App\Models\User;
use App\Services\Import\ProductCsvImporter;
use App\Support\ImportStatus;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function runProductImport(string $csv, ?string $importer = null): array
{
    Storage::fake('local');
    Storage::disk('local')->put('csv-imports/a.csv', $csv);
    $admin = User::factory()->create();
    $importer ??= ProductCsvImporter::class;

    ImportCsvFile::dispatchSync($importer, 'csv-imports/a.csv', false, $admin->id, 'Product', '/products');

    Storage::disk('local')->assertMissing('csv-imports/a.csv');

    return [ImportStatus::get($importer, $admin->id), $admin];
}

it('imports on the queue, verifies every row and notifies the admin', function () {
    [$status, $admin] = runProductImport("Name (EN),Price,SKU\nChair,120,C-1\nTable,abc,T-1\n");

    expect($status['state'])->toBe('done')
        ->and($status['result'])->toMatchArray(['created' => 1, 'skipped' => 1, 'verified' => 1, 'failed_checks' => []])
        ->and(Product::count())->toBe(1)
        ->and($admin->notifications()->count())->toBe(1);
});

it('reports a record that does not match the sheet after the import', function () {
    $importer = new class extends ProductCsvImporter
    {
        protected function importRow(array $row, bool $updateExisting, int $userId): array
        {
            $outcome = parent::importRow($row, $updateExisting, $userId);
            Product::query()->update(['price' => 1]);

            return $outcome;
        }
    };
    app()->instance($importer::class, $importer);

    [$status] = runProductImport("Name (EN),Price\nChair,120\n", $importer::class);

    expect($status['result']['verified'])->toBe(0)
        ->and($status['result']['failed_checks'][0])->toContain('price');
});

it('marks the import failed when the file cannot be read as that type', function () {
    [$status] = runProductImport("Wrong\nx\n");

    expect($status['state'])->toBe('failed')
        ->and($status['message'])->toContain('Name (EN)');
});

it('closes the modal once the file is queued and shows the progress on the list', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = tap(User::factory()->create())->assignRole('admin');
    Storage::fake('local');
    Queue::fake();

    Livewire::actingAs($admin)->test(ProductsIndex::class)
        ->call('openImport')
        ->set('importFile', UploadedFile::fake()->createWithContent('p.csv', "Name (EN)\nChair\n"))
        ->call('importCsv')
        ->assertSet('importModalOpen', false)
        ->assertSet('importState', 'queued')
        ->assertDispatched('close-modal', name: 'product-import')
        ->assertSee('Import is waiting in the queue');

    Queue::assertPushed(ImportCsvFile::class);

    // A reload picks the pending import back up.
    Livewire::test(ProductsIndex::class)->assertSee('Import is waiting in the queue');
});

it('shows a finished report in the modal, never on the list', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = tap(User::factory()->create())->assignRole('admin');
    ImportStatus::put(ProductCsvImporter::class, $admin->id, 'failed', message: 'Bad header');

    Livewire::actingAs($admin)->test(ProductsIndex::class)
        ->assertDontSee('Import failed: Bad header')
        ->call('openImport')
        ->assertSee('Import failed: Bad header')
        ->call('closeImport');

    expect(ImportStatus::get(ProductCsvImporter::class, $admin->id))->toBeNull();
});
