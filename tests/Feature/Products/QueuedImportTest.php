<?php

use App\Jobs\ImportCsvFile;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Models\DataTransfer;
use App\Models\Product;
use App\Models\User;
use App\Services\Import\ProductCsvImporter;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function queuedProductImport(User $admin, string $csv, ?string $importer = null): DataTransfer
{
    Storage::disk('local')->put('csv-imports/a.csv', $csv);

    return DataTransfer::create([
        'user_id' => $admin->id,
        'direction' => DataTransfer::IMPORT,
        'handler' => $importer ?? ProductCsvImporter::class,
        'label' => 'Product',
        'source_path' => 'csv-imports/a.csv',
    ]);
}

function runProductImport(string $csv, ?string $importer = null): array
{
    Storage::fake('local');
    $admin = User::factory()->create();
    $transfer = queuedProductImport($admin, $csv, $importer);

    ImportCsvFile::dispatchSync($transfer->id);

    Storage::disk('local')->assertMissing('csv-imports/a.csv');

    return [$transfer->refresh(), $admin];
}

it('imports on the queue, verifies every row and notifies the admin', function () {
    [$status, $admin] = runProductImport("Name (EN),Price,SKU\nChair,120,C-1\nTable,abc,T-1\n");

    expect($status->status)->toBe('done')
        ->and($status->result)->toMatchArray(['created' => 1, 'skipped' => 1, 'verified' => 1, 'failed_checks' => []])
        ->and(Product::count())->toBe(1)
        ->and($admin->notifications()->count())->toBe(1);
});

it('reports a record that does not match the sheet after the import', function () {
    $importer = new class extends ProductCsvImporter
    {
        public function importRow(array $row, bool $updateExisting, int $userId): array
        {
            $outcome = parent::importRow($row, $updateExisting, $userId);
            Product::query()->update(['price' => 1]);

            return $outcome;
        }
    };
    app()->instance($importer::class, $importer);

    [$status] = runProductImport("Name (EN),Price\nChair,120\n", $importer::class);

    expect($status->result['verified'])->toBe(0)
        ->and($status->result['failed_checks'][0])->toContain('price');
});

it('marks the import failed when the file cannot be read as that type', function () {
    [$status] = runProductImport("Wrong\nx\n");

    expect($status->status)->toBe('failed')
        ->and($status->message)->toContain('Name (EN)');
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
    $transfer = queuedProductImport($admin, "Name (EN)\n");
    $transfer->update(['status' => 'failed', 'message' => 'Bad header', 'dismissed_at' => null]);

    Livewire::actingAs($admin)->test(ProductsIndex::class)
        ->assertDontSee('Import failed: Bad header')
        ->call('openImport')
        ->assertSee('Import failed: Bad header')
        ->call('closeImport');

    expect($transfer->refresh()->dismissed_at)->not->toBeNull();
});

it('imports a big file in chunks and resumes where it stopped', function () {
    Storage::fake('local');
    Queue::fake();
    $admin = User::factory()->create();
    $rows = collect(range(1, ImportCsvFile::CHUNK + 5))->map(fn ($i) => "Chair {$i}")->implode("\n");
    $transfer = queuedProductImport($admin, "Name (EN)\n{$rows}\n");

    (new ImportCsvFile($transfer->id))->handle();

    expect($transfer->refresh()->status)->toBe('running')
        ->and($transfer->processed_rows)->toBe(ImportCsvFile::CHUNK)
        ->and(auth()->user())->toBeNull();
    Queue::assertPushed(ImportCsvFile::class);

    (new ImportCsvFile($transfer->id))->handle();

    expect($transfer->refresh()->status)->toBe('done')
        ->and($transfer->result['created'])->toBe(ImportCsvFile::CHUNK + 5)
        ->and(Product::count())->toBe(ImportCsvFile::CHUNK + 5);
});

it('offers the failed rows back as a csv', function () {
    [$transfer] = runProductImport("Name (EN),Price\nTable,abc\n");

    expect(Storage::disk('local')->get($transfer->file_path))->toContain('Table,abc');
});

it('does not import a cancelled transfer', function () {
    Storage::fake('local');
    $transfer = queuedProductImport(User::factory()->create(), "Name (EN)\nChair\n");
    $transfer->cancel();

    ImportCsvFile::dispatchSync($transfer->id);

    expect(Product::count())->toBe(0);
});
