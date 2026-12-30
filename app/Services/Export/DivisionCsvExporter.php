<?php

namespace App\Services\Export;

use App\Models\Division;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DivisionCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Division::query()
            ->with('country')
            ->whereIn('id', $this->ids($filters))
            ->orderBy('name')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'Country', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Division $division */
        $division = $record;

        return [
            $division->id,
            $division->name,
            $division->country?->name,
            $division->status,
            $division->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'divisions';
    }
}
