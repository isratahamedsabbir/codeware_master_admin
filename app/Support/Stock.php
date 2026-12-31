<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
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
    ): StockMovement {
        return DB::transaction(function () use ($product, $change, $type, $attributes, $note, $supplier, $orderId, $userId) {
            $locked = Product::withTrashed()->lockForUpdate()->findOrFail($product->id);

            $label = null;
            $balance = null;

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

            return StockMovement::create([
                'product_id' => $locked->id,
                'variation' => $label,
                'user_id' => $userId ?? auth()->id(),
                'order_id' => $orderId,
                'type' => $type,
                'change' => $change,
                'balance' => $balance,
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
