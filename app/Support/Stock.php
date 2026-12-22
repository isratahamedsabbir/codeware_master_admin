<?php

namespace App\Support;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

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
                        $label = collect($attributes)->map(fn ($v, $k) => "$k: $v")->implode(' · ');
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

    /** What is on the shelf right now for the base product or one combination. */
    public static function on(Product $product, array $attributes = []): int
    {
        if ($attributes !== []) {
            return (int) ($product->variationRow($attributes)['quantity'] ?? 0);
        }

        return (int) $product->quantity;
    }
}
