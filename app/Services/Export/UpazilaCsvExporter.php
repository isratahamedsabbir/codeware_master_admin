<?php

namespace App\Services\Export;

use App\Models\Upazila;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UpazilaCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Upazila::query()
            ->with('district.division')
            ->whereIn('id', $this->ids($filters))
            ->orderBy('name')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Name', 'District', 'Division', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Upazila $upazila */
        $upazila = $record;

        return [
            $upazila->id,
            $upazila->name,
            $upazila->district?->name,
            $upazila->district?->division?->name,
            $upazila->status,
            $upazila->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'upazilas';
    }
}
