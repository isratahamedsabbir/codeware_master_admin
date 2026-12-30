<?php

namespace App\Services\Export;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CategoryCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Category::query()
            ->with(['type', 'creator'])
            ->whereIn('id', $this->ids($filters))
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Type', 'Name (EN)', 'Name (BN)', 'Slug', 'Status', 'Created By', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Category $category */
        $category = $record;

        return [
            $category->id,
            $category->type?->getTranslation('name', 'en', false) ?: $category->type?->getTranslation('name', 'bn', false),
            $category->getTranslation('name', 'en', false),
            $category->getTranslation('name', 'bn', false),
            $category->slug,
            $category->status,
            $category->creator?->name,
            $category->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'categories';
    }
}
