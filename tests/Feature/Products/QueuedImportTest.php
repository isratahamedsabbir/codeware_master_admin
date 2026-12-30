<?php

use App\Jobs\ImportCsvFile;
use App\Models\Product;
use App\Models\User;
use App\Services\Import\ProductCsvImporter;
use App\Support\ImportStatus;
use Illuminate\Support\Facades\Storage;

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
