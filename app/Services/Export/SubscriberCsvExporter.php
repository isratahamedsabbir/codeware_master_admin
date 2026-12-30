<?php

namespace App\Services\Export;

use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SubscriberCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Subscriber::query()
            ->whereIn('id', $this->ids($filters))
            ->latest()
            ->orderByDesc('id');
    }

    public function headers(): array
    {
        return ['ID', 'Email', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Subscriber $subscriber */
        $subscriber = $record;

        return [
            $subscriber->id,
            $subscriber->email,
            $subscriber->status,
            $subscriber->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'subscribers';
    }
}
