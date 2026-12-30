<?php

use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

it('exports only the requested category ids as a downloadable csv, including the type', function () {
    $included = Category::factory()->product()->create(['name' => ['en' => 'Included Category', 'bn' => '']]);
    $excluded = Category::factory()->post()->create(['name' => ['en' => 'Excluded Category', 'bn' => '']]);

    $csv = exportedCsv('admin.categories.export', ['ids' => [$included->id]]);

    expect($csv)->toContain('Included Category')
        ->and($csv)->toContain('Product')
        ->and($csv)->not->toContain('Excluded Category');
});

it('exports nothing but the header row when no ids are given', function () {
    Category::factory()->create(['name' => ['en' => 'Included Category', 'bn' => '']]);

    $csv = exportedCsv('admin.categories.export');

    expect($csv)->toContain('Type')
        ->and($csv)->not->toContain('Included Category');
});
