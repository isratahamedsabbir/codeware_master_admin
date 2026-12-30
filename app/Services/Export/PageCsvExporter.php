<?php

namespace App\Services\Export;

use App\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PageCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        $ids = $this->ids($filters);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $type = (string) ($filters['type'] ?? '');

        return Page::query()
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q
                ->when($search, fn ($q) => $q->where(fn ($q) => $q
                    ->where('title->en', 'like', "%{$search}%")
                    ->orWhere('title->bn', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($type !== '' && $type !== 'all', fn ($q) => $q->where('type', $type)))
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headers(): array
    {
        return [
            'ID', 'Title (EN)', 'Title (BN)', 'Slug', 'Type', 'Template',
            'Status', 'Sort Order', 'Created At',
        ];
    }

    /**
     * @return list<int|string|null>
     */
    public function row(Model $record): array
    {
        /** @var Page $record */
        return [
            $record->id,
            $record->getTranslation('title', 'en', false),
            $record->getTranslation('title', 'bn', false),
            $record->slug,
            $record->type,
            $record->template,
            $record->status,
            $record->sort_order,
            $record->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'pages';
    }
}
