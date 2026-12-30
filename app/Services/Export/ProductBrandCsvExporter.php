<?php

namespace App\Services\Export;

use App\Models\ProductBrand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductBrandCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return ProductBrand::query()
            ->with('type')
            ->whereIn('id', $this->ids($filters))
            ->orderBy('sort_order')
            ->orderBy('name->en')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Type', 'Name (EN)', 'Name (BN)', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var ProductBrand $brand */
        $brand = $record;

        return [
            $brand->id,
            $brand->type?->getTranslation('name', 'en', false) ?: $brand->type?->getTranslation('name', 'bn', false),
            $brand->getTranslation('name', 'en', false),
            $brand->getTranslation('name', 'bn', false),
            $brand->status,
            $brand->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'product-brands';
    }
}
