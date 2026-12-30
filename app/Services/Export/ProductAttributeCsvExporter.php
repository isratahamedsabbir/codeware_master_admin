<?php

namespace App\Services\Export;

use App\Models\ProductAttribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductAttributeCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return ProductAttribute::query()
            ->whereIn('id', $this->ids($filters))
            ->orderBy('name')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'Values', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var ProductAttribute $attribute */
        $attribute = $record;

        return [
            $attribute->id,
            $attribute->name,
            implode(', ', $attribute->values ?? []),
            $attribute->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'product-attributes';
    }
}
