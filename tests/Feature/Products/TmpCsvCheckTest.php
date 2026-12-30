<?php

use App\Models\Product;
use App\Services\Import\ProductCsvImporter;

it('checks the file', function () {
    $r = (new ProductCsvImporter)->import('C:/Users/sabbir/AppData/Local/Temp/claude/s/826513003359/scratchpad/ebuybd-products-fixed.csv', false, App\Models\User::factory()->create()->id);
    fwrite(STDERR, json_encode([$r['created'], $r['skipped'], $r['verified'], $r['errors'], $r['failed_checks'], count($r['warnings']), Product::where('price', 0)->count(), Product::whereNotNull('discount_price')->count(), (int) Product::sum('quantity'), Product::whereNull('excerpt')->count()]));
    expect(true)->toBeTrue();
});
