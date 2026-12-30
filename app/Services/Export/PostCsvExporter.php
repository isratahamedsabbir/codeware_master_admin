<?php

namespace App\Services\Export;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PostCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        $ids = $this->ids($filters);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');

        return Post::query()
            ->with('category')
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q
                ->when($search, fn ($q) => $q->where(fn ($q) => $q
                    ->where('title->en', 'like', "%{$search}%")
                    ->orWhere('title->bn', 'like', "%{$search}%")
                    ->orWhereHas('page', fn ($p) => $p->where('slug', 'like', "%{$search}%"))))
                ->when($status, fn ($q) => $q->where('status', $status)))
            ->latest()
            ->orderByDesc('id');
    }

    /**
     * @return list<string>
     */
    public function headers(): array
    {
        return [
            'ID', 'Title (EN)', 'Title (BN)', 'Slug', 'Category', 'Status',
            'Published At', 'Created At', 'Description (EN)', 'Description (BN)',
        ];
    }

    /**
     * @return list<int|string|null>
     */
    public function row(Model $record): array
    {
        /** @var Post $record */
        return [
            $record->id,
            $record->getTranslation('title', 'en', false),
            $record->getTranslation('title', 'bn', false),
            $record->slug,
            $record->category?->getTranslation('name', 'en', false),
            $record->status,
            $record->published_at?->toDateTimeString(),
            $record->created_at?->toDateTimeString(),
            $record->getTranslation('description', 'en', false),
            $record->getTranslation('description', 'bn', false),
        ];
    }

    public function fileBaseName(): string
    {
        return 'posts';
    }
}
