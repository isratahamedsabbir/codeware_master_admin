<?php

use App\Models\ProductBrand;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('exports only the requested brand ids as a downloadable csv', function () {
    $included = ProductBrand::factory()->create(['name' => ['en' => 'Included Brand', 'bn' => '']]);
    $excluded = ProductBrand::factory()->create(['name' => ['en' => 'Excluded Brand', 'bn' => '']]);

    $csv = exportedCsv('admin.product-brands.export', ['ids' => [$included->id]]);

    expect($csv)->toContain('Included Brand')
        ->and($csv)->not->toContain('Excluded Brand');
});

it('exports nothing but the header row when no ids are given', function () {
    ProductBrand::factory()->create(['name' => ['en' => 'Included Brand', 'bn' => '']]);

    $csv = exportedCsv('admin.product-brands.export');

    expect($csv)->toContain('Name')
        ->and($csv)->not->toContain('Included Brand');
});
