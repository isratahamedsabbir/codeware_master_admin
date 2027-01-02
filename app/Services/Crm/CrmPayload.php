<?php

namespace App\Services\Crm;

use App\Models\CrmLink;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Locale;
use App\Support\UrlStructure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * How a record looks to the CRM: the same shape in a webhook and in the API.
 * Adding a field is safe; renaming or removing one breaks the CRM's mapping.
 */
class CrmPayload
{
    /** @return array<string, mixed> */
    public static function make(Model $record): array
    {
        return match (true) {
            $record instanceof User => self::customer($record),
            $record instanceof Product => self::product($record),
            $record instanceof Order => self::order($record),
        };
    }

    /** Changes only when something the CRM cares about does. */
    public static function hash(array $payload): string
    {
        return hash('sha256', (string) json_encode(Arr::except($payload, ['external_id', 'updated_at'])));
    }

    private static function customer(User $user): array
    {
        // Accounts hold no phone number; the customer's latest order does.
        $latest = Order::where('user_id', $user->id)->latest('id')->first(['customer_phone', 'shipping_address']);

        return [
            'site_id' => $user->id,
            'external_id' => CrmLink::externalId('customer', $user->id),
            'code' => $user->code,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
            'phone' => $latest?->customer_phone,
            'address' => $latest?->shipping_address,
            'blocked' => (bool) $user->is_blocked,
            'deleted' => false,
            'created_at' => $user->created_at?->toIso8601String(),
            'updated_at' => $user->updated_at?->toIso8601String(),
        ];
    }

    private static function product(Product $product): array
    {
        $product->loadMissing(['categories', 'brand', 'page']);

        return [
            'site_id' => $product->id,
            'external_id' => CrmLink::externalId('product', $product->id),
            'code' => $product->code,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'name' => $product->getTranslations('name'),
            'status' => $product->status,
            'product_type' => $product->product_type,
            'price' => (float) $product->price,
            'discount_price' => $product->discount_price !== null ? (float) $product->discount_price : null,
            'quantity' => (int) $product->quantity,
            'variations' => array_map(fn (array $row) => [
                'attributes' => $row['attributes'] ?? [],
                'sku' => $row['sku'] ?? null,
                'price' => isset($row['price']) ? (float) $row['price'] : null,
                'discount_price' => isset($row['discount_price']) ? (float) $row['discount_price'] : null,
                'quantity' => (int) ($row['quantity'] ?? 0),
            ], array_values($product->variations ?? [])),
            'categories' => $product->categories->map(fn ($category) => $category->getTranslation('name', Locale::primary()))->values()->all(),
            'brand' => $product->brand?->getTranslation('name', Locale::primary()),
            'image_url' => $product->featured_image ? self::absolute($product->featured_image) : null,
            'url' => $product->slug ? self::absolute(UrlStructure::path('product', $product->slug)) : null,
            'deleted' => $product->trashed(),
            'created_at' => $product->created_at?->toIso8601String(),
            'updated_at' => $product->updated_at?->toIso8601String(),
        ];
    }

    private static function order(Order $order): array
    {
        $order->loadMissing('items');

        return [
            'site_id' => $order->id,
            'external_id' => CrmLink::externalId('order', $order->id),
            'order_number' => $order->order_number,
            'source' => $order->source,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $order->payment_method,
            'customer' => [
                'site_id' => $order->user_id,
                'external_id' => CrmLink::externalId('customer', $order->user_id),
                'name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
            ],
            'shipping_address' => $order->shipping_address,
            'currency' => $order->currency,
            'subtotal' => (float) $order->subtotal,
            'coupon_code' => $order->coupon_code,
            'discount' => (float) $order->discount,
            'vat_amount' => (float) $order->vat_amount,
            'shipping_method' => $order->shipping_method,
            'shipping_cost' => (float) $order->shipping_cost,
            'extra_charge' => (float) $order->extra_charge,
            'total' => (float) $order->total,
            'notes' => $order->notes,
            'items' => $order->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'product_external_id' => CrmLink::externalId('product', $item->product_id),
                'name' => $item->item_name,
                'sku' => $item->sku,
                'attributes' => $item->variations ?? [],
                'unit_price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => (float) $item->line_total,
            ])->all(),
            'deleted' => $order->trashed(),
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }

    /** On the site's own host: url() would give the API's during an API request. */
    private static function absolute(string $path): string
    {
        return preg_match('#^https?://#i', $path) ? $path : rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
