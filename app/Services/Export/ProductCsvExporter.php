<?php

namespace App\Services\Export;

use App\Models\Product;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        $ids = $this->ids($filters);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');

        return Product::query()
            ->with(['categories', 'page', 'brand', 'dealer'])
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids), function ($q) use ($search, $status) {
                $q->when($search, fn ($q) => $q->where(fn ($q) => $q
                    ->where('name->en', 'like', "%{$search}%")
                    ->orWhere('name->bn', 'like', "%{$search}%")
                    ->orWhereHas('page', fn ($p) => $p->where('slug', 'like', "%{$search}%"))))
                    ->when($status, fn ($q) => $q->where('status', $status));
            })
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headers(): array
    {
        return [
            'ID', 'Name (EN)', 'Name (BN)', 'Slug', 'Category', 'Price',
            'Status', 'Featured', 'Sort Order', 'Created At', 'SKU', 'Quantity',
            'Discount Price', 'Product Type', 'Charge Shipping', 'Upcoming',
            'Brand', 'Dealer', 'Excerpt (EN)', 'Excerpt (BN)', 'Description (EN)', 'Description (BN)',
            'Cost Price', 'Reorder Level',
        ];
    }

    /**
     * @return list<int|float|string|null>
     */
    public function row(Model $record): array
    {
        /** @var Product $record */
        return [
            $record->id,
            $record->getTranslation('name', 'en', false),
            $record->getTranslation('name', 'bn', false),
            $record->slug,
            $record->categories->map(fn ($c) => $c->getTranslation('name', 'en', false))->implode(', '),
            $record->price,
            $record->status,
            $record->is_featured ? 'Yes' : 'No',
            $record->sort_order,
            $record->created_at?->toDateTimeString(),
            $record->sku,
            $record->quantity,
            $record->discount_price,
            $record->product_type,
            $record->charge_shipping ? 'Yes' : 'No',
            $record->is_upcoming ? 'Yes' : 'No',
            $record->brand?->getTranslation('name', 'en', false),
            $record->dealer?->name,
            $record->getTranslation('excerpt', 'en', false),
            $record->getTranslation('excerpt', 'bn', false),
            $record->getTranslation('description', 'en', false),
            $record->getTranslation('description', 'bn', false),
            $record->cost_price !== null && AdminAccess::seesCosts() ? (float) $record->cost_price : null,
            $record->reorder_level,
        ];
    }

    public function fileBaseName(): string
    {
        return 'products';
    }
}
