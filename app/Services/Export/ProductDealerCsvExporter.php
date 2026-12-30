<?php

namespace App\Services\Export;

use App\Models\ProductDealer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductDealerCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return ProductDealer::query()
            ->whereIn('id', $this->ids($filters))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'Mobile', 'Email', 'Address', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var ProductDealer $dealer */
        $dealer = $record;

        return [
            $dealer->id,
            $dealer->name,
            $dealer->mobile,
            $dealer->email,
            $dealer->address,
            $dealer->status,
            $dealer->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'product-dealers';
    }
}
