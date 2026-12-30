<?php

namespace App\Services\Export;

use App\Models\ShippingMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShippingMethodCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return ShippingMethod::query()
            ->whereIn('id', $this->ids($filters))
            ->orderByDesc('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'Cost', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var ShippingMethod $method */
        $method = $record;

        return [
            $method->id,
            $method->name,
            $method->cost,
            $method->status,
            $method->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'shipping-methods';
    }
}
