<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\AdminAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * The one place stock changes. Every change writes a StockMovement with the
 * balance after it, so the Inventory page can show why a number is what it is.
 *
 * A product with option combinations keeps a quantity per combination (in the
 * `variations` JSON); its own `quantity` is the overall figure and moves with
 * them, never below zero.
 */
class Stock
{
    /**
     * @param  array<string, string>  $attributes  the option combination, [] for the base product
     */
    public static function adjust(
        Product $product,
        int $change,
        string $type,
        array $attributes = [],
        ?string $note = null,
        ?string $supplier = null,
        ?int $orderId = null,
        ?int $userId = null,
        ?float $unitCost = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $change, $type, $attributes, $note, $supplier, $orderId, $userId, $unitCost) {
            $locked = Product::withTrashed()->lockForUpdate()->findOrFail($product->id);

            $label = null;
            $balance = null;

            if ($unitCost !== null && $change > 0) {
                static::averageCost($locked, $attributes, $change, $unitCost);
            }

            if ($attributes !== []) {
                $variations = $locked->variations ?? [];
                ksort($attributes);

                foreach ($variations as $i => $row) {
                    $rowAttrs = array_map('strval', $row['attributes'] ?? []);
                    ksort($rowAttrs);

                    if ($rowAttrs === $attributes) {
                        $balance = max(0, (int) ($row['quantity'] ?? 0) + $change);
                        $variations[$i]['quantity'] = $balance;
                        $label = static::label($attributes);
                        break;
                    }
                }

                if ($balance !== null) {
                    $locked->variations = $variations;
                    $locked->quantity = max(0, (int) $locked->quantity + $change);
                }
            }

            if ($balance === null) {
                $balance = max(0, (int) $locked->quantity + $change);
                $locked->quantity = $balance;
            }

            $locked->save();

            $product->setRawAttributes($locked->getAttributes(), true);

            static::alertWhenLow($locked, $label === null ? [] : $attributes, $balance, $change);

            return StockMovement::create([
                'product_id' => $locked->id,
                'variation' => $label,
                'user_id' => $userId ?? auth()->id(),
                'order_id' => $orderId,
                'type' => $type,
                'change' => $change,
                'balance' => $balance,
                'unit_cost' => $unitCost ?? $locked->unitCost($attributes),
                'supplier' => $supplier,
                'note' => $note,
            ]);
        });
    }

    /**
     * Takes an order's items off the shelf, or refuses the whole order when one
     * of them is short. Digital products have no stock. Products are locked in
     * id order so two orders for the same items cannot deadlock.
     *
     * @throws ValidationException
     */
    public static function takeFor(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items()->orderBy('product_id')->get() as $item) {
                $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);

                if (! $product || $product->isDigital()) {
                    continue;
                }

                $attributes = $item->variations ?? [];
                $left = static::on($product, $attributes);

                if ($left < $item->quantity) {
                    throw ValidationException::withMessages([
                        'items' => $left > 0
                            ? __('Only :count left of :product.', ['count' => $left, 'product' => $item->item_name])
                            : __(':product is out of stock.', ['product' => $item->item_name]),
                    ]);
                }

                static::adjust($product, -$item->quantity, 'sale', $attributes, "Order {$order->order_number}", null, $order->id);
            }
        });
    }

    /**
     * Puts back what a cancelled order took, less anything already returned. An
     * order that never took stock (placed before stock was tracked) adds none.
     */
    public static function giveBack(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items()->orderBy('product_id')->get() as $item) {
                $product = $item->product_id ? Product::withTrashed()->find($item->product_id) : null;

                if (! $product) {
                    continue;
                }

                $attributes = $item->variations ?? [];
                $taken = -(int) StockMovement::where('order_id', $order->id)
                    ->where('product_id', $product->id)
                    ->where('variation', $attributes === [] ? null : static::label($attributes))
                    ->sum('change');

                if ($taken > 0) {
                    static::adjust($product, min($taken, $item->quantity), 'return', $attributes, "Order {$order->order_number} cancelled", null, $order->id);
                }
            }
        });
    }

    /** The key of the product itself in levels(), as opposed to one of its options. */
    public const BASE = '_base';

    /**
     * Identifies one option of a product, or the product itself, whatever order
     * the attributes are in.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function key(array $attributes): string
    {
        return $attributes === [] ? self::BASE : static::label(array_map('strval', $attributes));
    }

    /**
     * What is on the shelf, per option: what an edit form remembers when it
     * opens, to hand back to saveProduct().
     *
     * @return array<string, int>
     */
    public static function levels(Product $product): array
    {
        $rows = $product->variations ?? [];

        return $rows === []
            ? [self::BASE => (int) $product->quantity]
            : collect($rows)->mapWithKeys(fn (array $row) => [static::key(static::attributesOf($row)) => (int) ($row['quantity'] ?? 0)])->all();
    }

    /** Rows older than combinations hold a single attribute/value pair. */
    private static function attributesOf(array $row): array
    {
        return $row['attributes'] ?? (filled($row['attribute'] ?? null) ? [$row['attribute'] => $row['value'] ?? ''] : []);
    }

    /**
     * Saves a product from a form or an import, with a movement for every
     * quantity that changed. The only way, besides adjust(), to write stock.
     *
     * An edit form passes $loaded, the levels() it opened with: only what the
     * person changed is applied, on top of today's stock, so a sale made while
     * the form was open is not undone. Without it the quantities are absolute.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, int>|null  $loaded
     */
    public static function saveProduct(?Product $product, array $data, ?array $loaded = null, ?string $note = null, ?int $userId = null): Product
    {
        return DB::transaction(function () use ($product, $data, $loaded, $note, $userId) {
            $saved = $product ? Product::withTrashed()->lockForUpdate()->findOrFail($product->id) : null;
            $before = $saved ? static::levels($saved) : [];

            if ($loaded !== null) {
                $data = static::mergeStock($saved, $data, $loaded, $before);
            }

            if ($saved) {
                $saved->update($data);
            } else {
                $saved = Product::create($data);
            }

            if ($saved->isDigital()) {
                return $saved;
            }

            $after = static::levels($saved);

            foreach ($after + array_fill_keys(array_keys($before), 0) as $key => $balance) {
                if ($balance === ($before[$key] ?? 0)) {
                    continue;
                }

                StockMovement::create([
                    'product_id' => $saved->id,
                    'variation' => $key === self::BASE ? null : $key,
                    'user_id' => $userId ?? auth()->id(),
                    'type' => $product ? 'adjustment' : 'initial',
                    'change' => $balance - ($before[$key] ?? 0),
                    'balance' => $balance,
                    'unit_cost' => $saved->variation_inventory[$key]['cost_price'] ?? $saved->cost_price,
                    'note' => $note,
                ]);
            }

            return $saved;
        });
    }

    private static function mergeStock(?Product $product, array $data, array $loaded, array $before): array
    {
        $now = fn (string $key, mixed $entered) => max(0, ($before[$key] ?? 0) + (int) $entered - ($loaded[$key] ?? 0));
        $rows = $data['variations'] ?? [];

        if ($rows === []) {
            return ['quantity' => $now(self::BASE, $data['quantity'] ?? 0)] + $data;
        }

        $old = collect($product->variations ?? [])->keyBy(fn (array $row) => static::key(static::attributesOf($row)));

        foreach ($rows as $i => $row) {
            $key = static::key($row['attributes']);
            // A form that does not know a field (the dealer's has no sku) must not erase it.
            $rows[$i] = ['quantity' => $now($key, $row['quantity'] ?? 0)] + $row + ($old[$key] ?? []);
        }

        // With options, the product's own figure is their sum.
        return ['variations' => $rows, 'quantity' => array_sum(array_column($rows, 'quantity'))] + $data;
    }

    /** New stock bought at another price moves the cost to the average of all units. */
    private static function averageCost(Product $product, array $attributes, int $received, float $paid): void
    {
        $onHand = max(0, static::on($product, $attributes));
        $cost = $product->unitCost($attributes);
        $average = $cost === null || $onHand === 0
            ? $paid
            : round(($onHand * $cost + $received * $paid) / ($onHand + $received), 4);

        if ($attributes === []) {
            $product->cost_price = $average;

            return;
        }

        $inventory = $product->variation_inventory ?? [];
        $inventory[static::key($attributes)]['cost_price'] = $average;
        $product->variation_inventory = $inventory;
    }

    /**
     * in | low | out. A product with options is out when every option is, and low
     * as soon as one of them is low or gone.
     */
    public static function status(Product $product): string
    {
        if ($product->isDigital()) {
            return 'in';
        }

        $levels = collect($product->visibleVariations())->map(fn (array $row) => static::level(
            (int) ($row['quantity'] ?? 0),
            $product->reorderLevel(static::attributesOf($row)),
        ));

        if ($levels->isEmpty()) {
            return static::level((int) $product->quantity, $product->reorderLevel());
        }

        return match (true) {
            $levels->every(fn (string $level) => $level === 'out') => 'out',
            $levels->contains(fn (string $level) => $level !== 'in') => 'low',
            default => 'in',
        };
    }

    public static function level(int $quantity, int $reorderLevel): string
    {
        return $quantity <= 0 ? 'out' : ($quantity <= $reorderLevel ? 'low' : 'in');
    }

    /** After the site-wide level changed: every product's status again. Returns how many moved. */
    public static function refreshStatuses(): int
    {
        $changed = 0;

        Product::withTrashed()
            ->select(['id', 'product_type', 'quantity', 'variations', 'variation_inventory', 'reorder_level', 'stock_status'])
            ->chunkById(500, function ($products) use (&$changed) {
                $products->groupBy(fn (Product $p) => static::status($p))->each(function ($group, string $status) use (&$changed) {
                    $ids = $group->where('stock_status', '!=', $status)->pluck('id');
                    $changed += $ids->count();

                    // toBase(): this is bookkeeping, not an edit of the product.
                    Product::withTrashed()->whereIn('id', $ids)->toBase()->update(['stock_status' => $status]);
                });
            });

        return $changed;
    }

    /**
     * Rings the admins' bell when this change took an item down to low, or to
     * nothing: once per step, not on every sale below the line.
     */
    private static function alertWhenLow(Product $product, array $attributes, int $balance, int $change): void
    {
        if ($change >= 0 || $product->status !== 'active' || $product->isDigital() || Outbound::muted()) {
            return;
        }

        $reorderLevel = $product->reorderLevel($attributes);
        $level = static::level($balance, $reorderLevel);

        if ($level === 'in' || $level === static::level($balance - $change, $reorderLevel)) {
            return;
        }

        $name = $product->getTranslation('name', Locale::primary()).($attributes === [] ? '' : ' ('.static::label($attributes).')');

        // Only once the sale is certain, and never at its expense.
        DB::afterCommit(fn () => rescue(fn () => Notification::send(
            User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->get(),
            new AdminAlert(
                $level === 'out' ? 'Out of stock' : 'Low stock',
                $level === 'out' ? $name : "{$name}: {$balance} left",
                route('admin.inventory', ['level' => $level]),
                'Inventory',
            ),
        )));
    }

    /** @param  array<string, string>  $attributes */
    private static function label(array $attributes): string
    {
        ksort($attributes);

        return collect($attributes)->map(fn ($v, $k) => "$k: $v")->implode(' · ');
    }

    /** What is on the shelf right now for the base product or one combination. */
    public static function on(Product $product, array $attributes = []): int
    {
        if ($attributes !== []) {
            return (int) ($product->variationRow($attributes)['quantity'] ?? 0);
        }

        return (int) $product->quantity;
    }
}
