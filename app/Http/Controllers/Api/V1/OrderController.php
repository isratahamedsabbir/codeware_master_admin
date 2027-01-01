<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\Transaction;
use App\Support\PaymentMethods;
use App\Support\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Placing an order. Products only — a service is booked (App\Models\Booking,
 * see POST /api/v1/bookings), never bought, so every line on an order is a
 * product and there is no per-item type to send or receive.
 */
class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless((bool) Setting::get('shop_enabled', true), 503, 'The shop is currently closed for new orders.');

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:30',
            'shipping_address' => 'required|string|max:2000',
            'shipping_method_id' => ['nullable', 'integer', Rule::exists('shipping_methods', 'id')->where('status', 'active')],
            'payment_method' => ['required', 'string', Rule::in(array_keys(PaymentMethods::available()))],
            'notes' => 'nullable|string|max:1000',
            'coupon_code' => 'nullable|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('status', 'active')->where('is_upcoming', false),
            ],
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.attributes' => 'sometimes|array|max:10',
            'items.*.attributes.*' => 'required|string|max:190',
        ]);

        $paymentMeta = $this->manualPaymentMeta($request, $validated['payment_method']);

        $products = Product::whereIn('id', collect($validated['items'])->pluck('product_id'))
            ->get()
            ->keyBy('id');

        // The same rule as the storefront checkout.
        if ($validated['payment_method'] === PaymentMethods::COD && $products->contains(fn (Product $product) => $product->isDigital())) {
            throw ValidationException::withMessages([
                'payment_method' => 'Cash on Delivery is not available for digital products.',
            ]);
        }

        $lines = collect($validated['items'])->map(function (array $item) use ($products) {
            $product = $products->get($item['product_id']);
            $quantity = (int) $item['quantity'];
            $attributes = array_map('strval', $item['attributes'] ?? []);
            $variation = $attributes !== [] ? $product->variationRow($attributes) : null;

            if ($attributes !== [] && $variation === null) {
                throw ValidationException::withMessages([
                    'items' => 'The selected combination is not available.',
                ]);
            }

            $unitPrice = $attributes !== [] ? $product->variationPrice($attributes) : (float) $product->price;
            $discountPrice = $product->effectiveDiscount($attributes);

            return [
                'product_id' => $product->id,
                'item_name' => $product->getTranslation('name', 'en', false),
                'sku' => filled($variation['sku'] ?? null) ? $variation['sku'] : $product->sku,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => round(($discountPrice ?? $unitPrice) * $quantity, 2),
                'variations' => $attributes !== [] ? $attributes : null,
            ];
        });

        $subtotal = round($lines->sum('line_total'), 2);
        $currency = (string) Setting::get('currency_code', 'BDT');

        [$couponCode, $discount] = $this->applyCoupon($validated['coupon_code'] ?? null, $subtotal, $lines, $products, $validated['customer_email'] ?? null, $request->user()?->id);

        $taxable = round($subtotal - $discount, 2);
        $vat = Setting::vatFor($taxable);
        $vatRate = Setting::vatEnabled() ? Setting::vatRate() : null;

        $shippingMethodId = $validated['shipping_method_id'] ?? null;

        if ($shippingMethodId === null && ShippingMethod::requiredFor($products)) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'Please choose a shipping method.',
            ]);
        }

        [$shippingMethod, $shippingCost] = $this->shippingSnapshot($shippingMethodId);
        $total = round($taxable + $vat + $shippingCost, 2);

        $order = $this->persistOrder($validated, $lines, $subtotal, $couponCode, $discount, $vat, $vatRate, $shippingMethod, $shippingCost, $total, $currency, $paymentMeta);

        return response()->json([
            'data' => $this->formatOrder($order->load('items.product')),
        ], 201);
    }

    /**
     * The proof a manual method (bKash, Nagad…) needs: the payer's number and a
     * TrxID no other order has used. Null for every other method.
     *
     * @return array{trx_id: string, payer_number: string}|null
     */
    private function manualPaymentMeta(Request $request, string $method): ?array
    {
        if (! PaymentMethods::isManual($method)) {
            return null;
        }

        $manual = $request->validate([
            'payer_number' => 'required|string|max:30',
            'trx_id' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
        ]);

        $trxId = strtoupper($manual['trx_id']);

        if (Transaction::where('meta->trx_id', $trxId)->exists()) {
            throw ValidationException::withMessages([
                'trx_id' => 'This TrxID has already been used on another order.',
            ]);
        }

        return ['trx_id' => $trxId, 'payer_number' => $manual['payer_number']];
    }

    /**
     * Validates a coupon_code against the cart and returns [code, discount] —
     * code is '' when none was given.
     *
     * @return array{0: string, 1: float}
     */
    private function applyCoupon(?string $couponCode, float $subtotal, Collection $lines, Collection $products, ?string $email = null, ?int $userId = null): array
    {
        $couponCode = trim(strtoupper((string) $couponCode));

        if ($couponCode === '') {
            return ['', 0.0];
        }

        $coupon = Coupon::where('code', $couponCode)->first();

        if (! $coupon || ! $coupon->isValidFor($subtotal)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'The coupon code is invalid or no longer available.',
            ]);
        }

        if ($coupon->exhaustedForCustomer($email, $userId)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'You have already used this coupon the maximum number of times.',
            ]);
        }

        $hasDiscountedItem = $lines->contains(fn (array $line) => ($product = $products->get($line['product_id'])) !== null
            && ($product->hasDiscount() || $product->flashPrice((float) $product->price) !== null));

        if ($hasDiscountedItem) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon cannot be used with discounted products.',
            ]);
        }

        $hasUncoveredItem = $lines->contains(fn (array $line) => ! $coupon->appliesToProduct($line['product_id']));

        if ($hasUncoveredItem) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon does not apply to one or more items in your cart.',
            ]);
        }

        return [$couponCode, $coupon->discountFor($subtotal)];
    }

    /**
     * Resolves an active shipping method's name + cost for the order snapshot.
     * The cost comes from the table, never the client. Null/0.00 when the
     * customer picks no method.
     *
     * @return array{0: ?string, 1: float}
     */
    private function shippingSnapshot(?int $shippingMethodId): array
    {
        if ($shippingMethodId === null) {
            return [null, 0.0];
        }

        $method = ShippingMethod::active()->find($shippingMethodId);

        if (! $method) {
            throw ValidationException::withMessages([
                'shipping_method_id' => 'The selected shipping method is no longer available.',
            ]);
        }

        return [$method->name, (float) $method->cost];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array{trx_id: string, payer_number: string}|null  $paymentMeta
     */
    private function persistOrder(array $validated, Collection $lines, float $subtotal, string $couponCode, float $discount, float $vat, ?float $vatRate, ?string $shippingMethod, float $shippingCost, float $total, string $currency, ?array $paymentMeta): Order
    {
        return DB::transaction(function () use ($validated, $lines, $subtotal, $couponCode, $discount, $vat, $vatRate, $shippingMethod, $shippingCost, $total, $currency, $paymentMeta) {
            if ($couponCode !== '') {
                Coupon::redeem($couponCode, $subtotal, $validated['customer_email'], auth('sanctum')->id());
            }

            $order = Order::create([
                'user_id' => auth('sanctum')->id(),
                'source' => 'api',
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'shipping_address' => $validated['shipping_address'] ?? null,
                'payment_method' => $validated['payment_method'],
                'currency' => $currency,
                'subtotal' => $subtotal,
                'coupon_code' => $couponCode !== '' ? $couponCode : null,
                'discount' => $discount,
                'vat_amount' => $vat,
                'vat_rate' => $vatRate,
                'shipping_method' => $shippingMethod,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'notes' => $validated['notes'] ?? null,
            ]);

            $order->items()->createMany($lines->all());

            Stock::takeFor($order);

            Transaction::create([
                'order_id' => $order->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $total,
                'currency' => $currency,
                'meta' => $paymentMeta,
            ]);

            return $order;
        });
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $order = Order::with(['items.product', 'transactions'])
            ->where('order_number', $orderNumber)
            ->where('customer_email', $validated['email'])
            ->first();

        // Same answer for "no such order" and "wrong email", so a script
        // probing order numbers can't tell them apart.
        abort_if($order === null, 404, 'Order not found.');

        return response()->json([
            'data' => $this->formatOrder($order, withTransactions: true),
        ]);
    }

    private function formatOrder(Order $order, bool $withTransactions = false): array
    {
        $data = [
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'currency' => $order->currency,
            'subtotal' => (float) $order->subtotal,
            'coupon_code' => $order->coupon_code,
            'discount' => (float) $order->discount,
            'vat_amount' => (float) $order->vat_amount,
            'vat_rate' => $order->vat_rate !== null ? (float) $order->vat_rate : null,
            'shipping_method' => $order->shipping_method,
            'shipping_cost' => (float) $order->shipping_cost,
            'total' => (float) $order->total,
            'created_at' => $order->created_at?->toIso8601String(),
            'created_at_display' => $order->created_at?->toDisplay(),
            'items' => $order->items->map(fn ($item) => [
                'product_code' => $item->product?->code,
                'item_name' => $item->item_name,
                'sku' => $item->sku,
                'variations' => $item->variations ?: null,
                'unit_price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => (float) $item->line_total,
            ]),
        ];

        if ($withTransactions) {
            $data['transactions'] = $order->transactions->map(fn ($t) => [
                'reference' => $t->reference,
                'payment_method' => $t->payment_method,
                'amount' => (float) $t->amount,
                'status' => $t->status,
                'paid_at' => $t->paid_at?->toIso8601String(),
                'paid_at_display' => $t->paid_at?->toDisplay(),
            ]);
        }

        return $data;
    }
}
