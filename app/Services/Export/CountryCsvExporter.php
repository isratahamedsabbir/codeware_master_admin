<?php

namespace App\Services\Export;

use App\Models\Country;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CountryCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Country::query()
            ->whereIn('id', $this->ids($filters))
            ->orderBy('name')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Country $country */
        $country = $record;

        return [
            $country->id,
            $country->name,
            $country->status,
            $country->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'countries';
    }
}
