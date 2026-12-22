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

    public bool $lowOnly = false;

    public ?int $adjustingId = null;

    /** Index into the product's visible variations, '' = the product itself. */
    public string $variantIndex = '';

    /** in = stock received, out = removed, set = the counted figure. */
    public string $mode = 'in';

    public string $type = 'purchase';

    public string $quantity = '';

    public string $supplier = '';

    public string $note = '';

    public function updatedLowOnly(): void
    {
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function adjust(int $productId): void
    {
        $this->reset('variantIndex', 'quantity', 'supplier', 'note');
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

    public function render()
    {
        $min = Setting::productMinStockQuantity();
        $term = trim($this->search);

        $products = $this->tab === 'stock'
            ? Product::query()->where('product_type', '!=', 'digital')
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('name->en', 'like', "%{$term}%")->orWhere('name->bn', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")->orWhere('barcode', 'like', "%{$term}%")))
                ->when($this->lowOnly, fn ($q) => $q->where(fn ($w) => $w->whereNull('quantity')->orWhere('quantity', '<=', $min)))
                ->orderByRaw('COALESCE(quantity, 0)')->orderBy('id')
                ->paginate($this->perPage)
            : null;

        $movements = $this->tab === 'history'
            ? StockMovement::with('product', 'user', 'order')
                ->when($term !== '', fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name->en', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")))
                ->latest('id')->paginate($this->perPage)
            : null;

        return view('livewire.admin.inventory.index', [
            'products' => $products,
            'movements' => $movements,
            'min' => $min,
            'adjusting' => $this->adjustingId ? Product::find($this->adjustingId) : null,
            'lowCount' => Product::where('product_type', '!=', 'digital')->where(fn ($w) => $w->whereNull('quantity')->orWhere('quantity', '<=', $min))->count(),
        ])->layout('layouts.admin', ['title' => 'Inventory', 'hidePageHeading' => true]);
    }
}
