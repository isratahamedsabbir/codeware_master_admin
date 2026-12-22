<?php

namespace App\Livewire\Admin\Inventory;

use App\Concerns\HasPerPage;
use App\Concerns\WithSearch;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Support\AdminActivity;
use App\Support\Stock;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Stock on hand per product (and per option combination), with a movement
 * history: purchases in, adjustments, damage, POS sales and returns.
 */
class Index extends Component
{
    use HasPerPage, WithPagination, WithSearch;

    /** 'stock' or 'history'. */
    public string $tab = 'stock';

    /** all | in | low | out */
    public string $level = 'all';

    /** History filter: '' = every movement type. */
    public string $moveType = '';

    public ?int $adjustingId = null;

    /** Index into the product's visible variations, '' = the product itself. */
    public string $variantIndex = '';

    /** in = stock received, out = removed, set = the counted figure. */
    public string $mode = 'in';

    public string $type = 'purchase';

    public string $quantity = '';

    public string $supplier = '';

    public string $note = '';

    public function updatedLevel(): void
    {
        $this->resetPage();
    }

    public function updatedMoveType(): void
    {
        $this->resetPage();
    }

    public function setLevel(string $level): void
    {
        $this->tab = 'stock';
        $this->level = in_array($level, ['all', 'in', 'low', 'out'], true) ? $level : 'all';
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function adjust(int $productId, ?int $variant = null): void
    {
        $this->reset('variantIndex', 'quantity', 'supplier', 'note');
        $this->variantIndex = $variant === null ? '' : (string) $variant;
        $this->mode = 'in';
        $this->type = 'purchase';
        $this->resetErrorBag();
        $this->adjustingId = $productId;
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
        $this->type = match ($this->mode) {
            'in' => 'purchase',
            'out' => 'damage',
            default => 'adjustment',
        };
    }

    public function closeAdjust(): void
    {
        $this->adjustingId = null;
    }

    public function save(): void
    {
        $this->validate([
            'mode' => ['required', Rule::in(['in', 'out', 'set'])],
            'type' => ['required', Rule::in(['purchase', 'adjustment', 'damage'])],
            'quantity' => 'required|integer|min:0|max:1000000',
            'supplier' => 'nullable|string|max:150',
            'note' => 'nullable|string|max:500',
        ]);

        $product = Product::findOrFail($this->adjustingId);
        $attributes = [];

        if ($this->variantIndex !== '') {
            $row = $product->visibleVariations()[(int) $this->variantIndex] ?? null;

            if (! $row) {
                $this->addError('variantIndex', 'Pick an option.');

                return;
            }

            $attributes = array_map('strval', $row['attributes'] ?? []);
        } elseif ($product->hasVisibleVariations()) {
            $this->addError('variantIndex', 'Pick which option to change.');

            return;
        }

        $current = Stock::on($product, $attributes);
        $qty = (int) $this->quantity;
        $change = match ($this->mode) {
            'in' => $qty,
            'out' => -min($qty, $current),
            default => $qty - $current,
        };

        if ($change === 0) {
            $this->closeAdjust();

            return;
        }

        $movement = Stock::adjust(
            $product, $change, $this->mode === 'set' ? 'adjustment' : $this->type, $attributes,
            trim($this->note) ?: null, trim($this->supplier) ?: null, null, auth()->id(),
        );

        AdminActivity::log('updated', "Stock of {$product->getTranslation('name', 'en', false)} changed by {$change} (now {$movement->balance})");

        $this->dispatch('notify', message: 'Stock updated');
        $this->closeAdjust();
    }

    /** Physical products only — digital ones have no shelf. */
    private function physical()
    {
        return Product::query()->where('product_type', '!=', 'digital');
    }

    public function render()
    {
        $min = Setting::productMinStockQuantity();
        $term = trim($this->search);

        $products = $this->tab === 'stock'
            ? $this->physical()
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('name->en', 'like', "%{$term}%")->orWhere('name->bn', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")->orWhere('barcode', 'like', "%{$term}%")))
                ->when($this->level === 'out', fn ($q) => $q->whereRaw('COALESCE(quantity, 0) <= 0'))
                ->when($this->level === 'low', fn ($q) => $q->whereRaw('COALESCE(quantity, 0) > 0')->where('quantity', '<=', $min))
                ->when($this->level === 'in', fn ($q) => $q->where('quantity', '>', $min))
                ->orderByRaw('COALESCE(quantity, 0)')->orderBy('id')
                ->paginate($this->perPage)
            : null;

        $movements = $this->tab === 'history'
            ? StockMovement::with('product', 'user', 'order')
                ->when($this->moveType !== '', fn ($q) => $q->where('type', $this->moveType))
                ->when($term !== '', fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name->en', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")))
                ->latest('id')->paginate($this->perPage)
            : null;

        $stats = [
            'products' => $this->physical()->count(),
            'units' => (int) $this->physical()->sum('quantity'),
            'out' => $this->physical()->whereRaw('COALESCE(quantity, 0) <= 0')->count(),
            'low' => $this->physical()->whereRaw('COALESCE(quantity, 0) > 0')->where('quantity', '<=', $min)->count(),
            'value' => (float) $this->physical()->selectRaw('COALESCE(SUM(quantity * COALESCE(NULLIF(discount_price, 0), price)), 0) as v')->value('v'),
        ];

        return view('livewire.admin.inventory.index', [
            'products' => $products,
            'movements' => $movements,
            'min' => $min,
            'stats' => $stats,
            'adjusting' => $this->adjustingId ? Product::find($this->adjustingId) : null,
        ])->layout('layouts.admin', ['title' => 'Inventory', 'hidePageHeading' => true]);
    }
}
