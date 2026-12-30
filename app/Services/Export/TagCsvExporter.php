<?php

namespace App\Services\Export;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TagCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Tag::query()
            ->with('type')
            ->whereIn('id', $this->ids($filters))
            ->orderBy('id');
    }

    public function headers(): array
    {
        return ['ID', 'Type', 'Name (EN)', 'Name (BN)', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Tag $tag */
        $tag = $record;

        return [
            $tag->id,
            $tag->type?->getTranslation('name', 'en', false) ?: $tag->type?->getTranslation('name', 'bn', false),
            $tag->getTranslation('name', 'en', false),
            $tag->getTranslation('name', 'bn', false),
            $tag->status,
            $tag->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'tags';
    }
}
