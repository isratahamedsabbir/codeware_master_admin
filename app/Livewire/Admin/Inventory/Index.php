<?php

namespace App\Livewire\Admin\Inventory;

use App\Concerns\HasPerPage;
use App\Concerns\WithSearch;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Support\AdminAccess;
use App\Support\AdminActivity;
use App\Support\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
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

    /** all | in | low | out. In the address, so a low-stock alert can open it. */
    #[Url(except: 'all')]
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

    /** What one unit of the received stock cost; blank = the cost stays as it is. */
    public string $unitCost = '';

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
        $this->reset('variantIndex', 'quantity', 'unitCost', 'supplier', 'note');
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
            'unitCost' => 'nullable|numeric|min:0|max:99999999',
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
            $this->mode === 'in' && $this->unitCost !== '' && AdminAccess::seesCosts() ? (float) $this->unitCost : null,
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

    /**
     * What the stock on hand cost, and how many stocked products have no cost
     * yet (so the figure is not mistaken for a complete one).
     *
     * @return array{value: float, uncosted: int}
     */
    private function stockValue(): array
    {
        $plain = $this->physical()->whereNull('variation_inventory');
        $value = (float) (clone $plain)->sum(DB::raw('quantity * cost_price'));
        $uncosted = (clone $plain)->whereNull('cost_price')->where('quantity', '>', 0)->count();

        // Options with a cost of their own cannot be added up in SQL.
        $this->physical()->whereNotNull('variation_inventory')
            ->select(['id', 'quantity', 'variations', 'variation_inventory', 'cost_price'])
            ->chunkById(500, function ($products) use (&$value, &$uncosted) {
                foreach ($products as $product) {
                    $missing = false;

                    foreach (Stock::levels($product) as $key => $quantity) {
                        $cost = $product->variation_inventory[$key]['cost_price'] ?? $product->cost_price;
                        $missing = $missing || ($cost === null && $quantity > 0);
                        $value += $quantity * (float) $cost;
                    }

                    $uncosted += $missing ? 1 : 0;
                }
            });

        return ['value' => $value, 'uncosted' => $uncosted];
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
                ->when(in_array($this->level, ['in', 'low', 'out'], true), fn ($q) => $q->where('stock_status', $this->level))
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
            'out' => $this->physical()->where('stock_status', 'out')->count(),
            'low' => $this->physical()->where('stock_status', 'low')->count(),
            ...(AdminAccess::seesCosts() ? $this->stockValue() : []),
        ];

        return view('livewire.admin.inventory.index', [
            'products' => $products,
            'movements' => $movements,
            'min' => $min,
            'stats' => $stats,
            'seesCosts' => AdminAccess::seesCosts(),
            'changesStock' => AdminAccess::changesStock(),
            'adjusting' => $this->adjustingId ? Product::find($this->adjustingId) : null,
        ])->layout('layouts.admin', ['title' => 'Inventory', 'hidePageHeading' => true]);
    }
}
