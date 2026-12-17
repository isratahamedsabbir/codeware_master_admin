<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Who may download a digital product's file: anyone with a (non-cancelled,
 * non-refunded) order for it on their account. Buying once is enough — the
 * product stays on the buyer's profile and can be downloaded any time, with
 * no limit, as long as the order is not cancelled or refunded.
 */
class DigitalDownloads
{
    public const VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov', 'm4v'];

    /** PDF, Word documents and video. */
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'mp4', 'webm', 'mov', 'm4v'];

    /** Per-file upload ceiling, in kilobytes (500 MB). */
    public const MAX_KB = 512000;

    public const DISK = 'local';

    public const DIRECTORY = 'digital-products';

    /**
     * Every product with files the user has bought, newest purchase first,
     * each with a `purchased_at` attribute set from its latest order.
     *
     * @return Collection<int, Product>
     */
    public static function for(User $user): Collection
    {
        $orders = Order::forCustomer($user)
            ->where('status', '!=', 'cancelled')
            ->whereNotIn('payment_status', ['failed', 'refunded'])
            ->whereHas('items.product', fn ($q) => $q->where('product_type', 'digital')->whereHas('files'))
            ->with(['items.product.files'])
            ->latest()
            ->get();

        $products = collect();

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $product = $item->product;

                if ($product?->hasDigitalFile() && ! $products->has($product->id)) {
                    $product->setAttribute('purchased_at', $order->created_at);
                    $products->put($product->id, $product);
                }
            }
        }

        return $products->values();
    }

    /** Only someone who bought the product — nobody else can view or download its files. */
    public static function canDownload(User $user, Product $product): bool
    {
        return self::for($user)->contains('id', $product->id);
    }
}
