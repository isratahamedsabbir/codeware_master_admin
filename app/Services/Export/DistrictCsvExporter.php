<?php

namespace App\Services\Export;

use App\Models\District;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DistrictCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return District::query()
            ->with(['division', 'country'])
            ->whereIn('id', $this->ids($filters))
            ->orderBy('name')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'Division', 'Country', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var District $district */
        $district = $record;

        return [
            $district->id,
            $district->name,
            $district->division?->name,
            $district->country?->name,
            $district->status,
            $district->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'districts';
    }
}
