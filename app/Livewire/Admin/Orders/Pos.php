<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Services\OrderPlacement;
use App\Support\AdminActivity;
use App\Support\PaymentMethods;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Point of sale: staff pick products from a grid, build a cart, take the
 * customer's details (optional — walk-in by default) and a payment, and the
 * sale becomes an order through the same OrderPlacement pipeline as checkout,
 * with source "pos".
 */
class Pos extends Component
{
    public string $search = '';

    public string $categoryId = '';

    public string $brandId = '';

    public int $limit = 48;

    /** @var array<int, array{key: string, product_id: int, attributes: array<string, string>, quantity: int}> */
    public array $cart = [];

    /** Product whose option combinations are being picked (null = none open). */
    public ?int $pickingProductId = null;

    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerEmail = '';

    public string $paymentMethod = '';

    public bool $markPaid = true;

    public string $coupon = '';

    public string $discount = '';

    public string $extraCharge = '';

    public string $received = '';

    public string $notes = '';

    public ?int $lastOrderId = null;

    /** Cash handed over / change due on the sale just completed, for its receipt. */
    public ?float $lastTendered = null;

    public ?float $lastChange = null;

    public function mount(): void
    {
        $this->paymentMethod = array_key_first(PaymentMethods::available()) ?? PaymentMethods::COD;
    }

    public function updatedSearch(): void
    {
        $this->limit = 48;
    }

    public function updatedCategoryId(): void
    {
        $this->limit = 48;
    }

    public function updatedBrandId(): void
    {
        $this->limit = 48;
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'categoryId', 'brandId');
        $this->limit = 48;
    }

    /**
     * Enter in the search box: adds the product when the search narrows to one
     * (an exact SKU wins), so a barcode scanner — which types the SKU and
     * presses Enter — rings items up without touching the mouse.
     */
    public function addFirst(): void
    {
        $term = trim($this->search);

        if ($term === '') {
            return;
        }

        $matches = Product::active()->where('is_upcoming', false)
            ->where(fn ($w) => $w->where('sku', $term)
                ->orWhere('name->en', 'like', "%{$term}%")
                ->orWhere('name->bn', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%"))
            ->orderByRaw('sku = ? desc', [$term])
            ->limit(2)
            ->get();

        $exact = $matches->firstWhere('sku', $term);
        $pick = $exact ?? ($matches->count() === 1 ? $matches->first() : null);

        if ($pick) {
            $this->addProduct($pick->id);
            $this->search = '';
        }
    }

    public function setReceived(string $amount): void
    {
        $this->received = $amount;
    }

    public function loadMore(): void
    {
        $this->limit += 48;
    }

    public function addProduct(int $productId): void
    {
        // Picking a product while the last sale's receipt is still on screen
        // starts the next sale — no need to press "New sale" first.
        $this->newSale();

        $product = Product::active()->where('is_upcoming', false)->findOrFail($productId);

        if ($product->hasVisibleVariations()) {
            $this->pickingProductId = $product->id;

            return;
        }

        if (! $product->inStock()) {
            $this->dispatch('notify', message: 'This product is out of stock');

            return;
        }

        $this->pushLine($product->id, []);
    }

    public function chooseVariation(int $index): void
    {
        $product = Product::active()->where('is_upcoming', false)->findOrFail((int) $this->pickingProductId);
        $row = $product->visibleVariations()[$index] ?? null;

        if (! $row) {
            return;
        }

        $attributes = array_map('strval', $row['attributes'] ?? []);

        if (! $product->variationInStock($attributes)) {
            $this->dispatch('notify', message: 'This option is out of stock');

            return;
        }

        $this->pushLine($product->id, $attributes);
        $this->pickingProductId = null;
    }

    public function closePicker(): void
    {
        $this->pickingProductId = null;
    }

    private function pushLine(int $productId, array $attributes): void
    {
        ksort($attributes);
        $key = $productId.':'.md5(json_encode($attributes));

        foreach ($this->cart as $i => $line) {
            if ($line['key'] === $key) {
                $this->cart[$i]['quantity'] = min(1000, $line['quantity'] + 1);

                return;
            }
        }

        $this->cart[] = ['key' => $key, 'product_id' => $productId, 'attributes' => $attributes, 'quantity' => 1];
    }

    public function increment(string $key): void
    {
        foreach ($this->cart as $i => $line) {
            if ($line['key'] === $key) {
                $this->cart[$i]['quantity'] = min(1000, $line['quantity'] + 1);
            }
        }
    }

    public function decrement(string $key): void
    {
        foreach ($this->cart as $i => $line) {
            if ($line['key'] === $key) {
                $this->cart[$i]['quantity'] > 1 ? $this->cart[$i]['quantity']-- : $this->removeLine($key);
            }
        }
    }

    public function removeLine(string $key): void
    {
        $this->cart = array_values(array_filter($this->cart, fn ($l) => $l['key'] !== $key));
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->reset('coupon', 'discount', 'extraCharge', 'received');
    }

    /**
     * Cart lines with prices worked out the way OrderPlacement does, so the
     * figures on screen match the order that gets written.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function lines(): Collection
    {
        $products = Product::whereIn('id', collect($this->cart)->pluck('product_id'))->get()->keyBy('id');

        return collect($this->cart)->map(function (array $line) use ($products) {
            $product = $products->get($line['product_id']);

            if (! $product) {
                return null;
            }

            $attrs = $line['attributes'];
            $unit = $attrs !== [] ? $product->variationPrice($attrs) : (float) $product->price;
            $sale = $product->effectiveDiscount($attrs);
            $price = $sale ?? $unit;

            return $line + [
                'name' => $product->getTranslation('name', 'en', false),
                'image' => $product->featured_image,
                'unit' => $unit,
                'price' => $price,
                'discounted' => $sale !== null,
                'total' => round($price * $line['quantity'], 2),
            ];
        })->filter()->values();
    }

    /**
     * @return array{subtotal: float, discount: float, charge: float, total: float, change: float}
     */
    private function totals(Collection $lines): array
    {
        $subtotal = round($lines->sum('total'), 2);
        $discount = min($subtotal, max(0, round((float) $this->discount, 2)));
        $charge = max(0, round((float) $this->extraCharge, 2));
        $total = round($subtotal - $discount + $charge, 2);
        $change = $this->received !== '' ? round((float) $this->received - $total, 2) : 0.0;

        return compact('subtotal', 'discount', 'charge', 'total', 'change');
    }

    public function placeOrder(OrderPlacement $placement): void
    {
        $this->validate([
            'customerName' => 'nullable|string|max:255',
            'customerPhone' => 'nullable|string|max:30',
            'customerEmail' => 'nullable|email|max:255',
            'paymentMethod' => ['required', Rule::in(array_keys(PaymentMethods::available()))],
            'coupon' => 'nullable|string|max:50',
            'discount' => 'nullable|numeric|min:0|max:99999999',
            'extraCharge' => 'nullable|numeric|min:0|max:99999999',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($this->cart === []) {
            $this->addError('cart', 'Add at least one product.');

            return;
        }

        try {
            $order = $placement->placeProducts(
                collect($this->cart)->map(fn (array $l) => ['product_id' => $l['product_id'], 'quantity' => $l['quantity'], 'attributes' => $l['attributes']])->all(),
                [
                    // With an email the sale creates (or finds) that customer's account,
                    // so a blank name falls back to the part before the @.
                    'customer_name' => trim($this->customerName) ?: (trim($this->customerEmail) !== '' ? Str::before(trim($this->customerEmail), '@') : 'Walk-in customer'),
                    // A walk-in has no address on file: the reserved .invalid
                    // domain is skipped by OrderPlacement, so no account or mail.
                    'customer_email' => trim($this->customerEmail) ?: 'walk-in@pos.invalid',
                    'customer_phone' => trim($this->customerPhone) ?: 'N/A',
                    'shipping_address' => 'In-store sale (POS)',
                    'payment_method' => $this->paymentMethod,
                    'notes' => $this->notes ?: null,
                ],
                $this->coupon ?: null,
                null,
                onBehalfOfCustomer: true,
                source: 'pos',
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->addError('cart', $messages[0] ?? 'The order could not be placed.');
            }

            return;
        }

        // Manual discount / surcharge on top of the coupon, then the total.
        $discount = round((float) $order->discount, 2);
        $charge = 0.0;
        $subtotalAfterCoupon = (float) $order->subtotal - $discount;
        $extraDiscount = min(max(0, round((float) $this->discount, 2)), max(0, $subtotalAfterCoupon));
        $discount = round($discount + $extraDiscount, 2);
        $charge = max(0, round((float) $this->extraCharge, 2));
        $total = round((float) $order->subtotal - $discount + (float) $order->vat_amount + (float) $order->shipping_cost + $charge, 2);

        $order->update([
            'discount' => $discount,
            'extra_charge' => $charge,
            'total' => $total,
            'status' => 'delivered',
            'delivered_at' => now(),
            'payment_status' => $this->markPaid ? 'paid' : 'pending',
        ]);

        $order->transactions()->latest()->first()?->update(array_filter([
            'amount' => $total,
            'status' => $this->markPaid ? 'success' : null,
            'paid_at' => $this->markPaid ? now() : null,
        ], fn ($v) => $v !== null));

        AdminActivity::log('created', "POS sale: order #{$order->order_number}");

        $this->lastOrderId = $order->id;
        $this->lastTendered = $this->received !== '' ? round((float) $this->received, 2) : null;
        $this->lastChange = $this->lastTendered !== null ? round($this->lastTendered - $total, 2) : null;
        $this->cart = [];
        $this->reset('customerName', 'customerPhone', 'customerEmail', 'coupon', 'discount', 'extraCharge', 'received', 'notes');
        $this->dispatch('notify', message: "Order {$order->order_number} placed");
    }

    public function newSale(): void
    {
        $this->lastOrderId = null;
    }

    public function render()
    {
        $term = trim($this->search);

        $products = Product::active()->where('is_upcoming', false)
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name->en', 'like', "%{$term}%")
                ->orWhere('name->bn', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")))
            ->when($this->categoryId !== '', fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereKey((int) $this->categoryId)))
            ->when($this->brandId !== '', fn ($q) => $q->where('brand_id', (int) $this->brandId))
            ->orderBy('name->en')
            ->limit($this->limit + 1)
            ->get();

        $hasMore = $products->count() > $this->limit;
        $lines = $this->lines();

        return view('livewire.admin.orders.pos', [
            'products' => $products->take($this->limit),
            'hasMore' => $hasMore,
            'categories' => ProductCategory::where('status', 'active')
                ->withCount(['products as products_count' => fn ($q) => $q->active()->where('is_upcoming', false)])
                ->orderBy('name->en')->get()->filter(fn ($c) => $c->products_count > 0)->values(),
            'brands' => ProductBrand::where('status', 'active')
                ->withCount(['products as products_count' => fn ($q) => $q->active()->where('is_upcoming', false)])
                ->orderBy('name->en')->get()->filter(fn ($b) => $b->products_count > 0)->values(),
            'lines' => $lines,
            'totals' => $this->totals($lines),
            'paymentMethods' => PaymentMethods::available(),
            'picking' => $this->pickingProductId ? Product::find($this->pickingProductId) : null,
            'lastOrder' => $this->lastOrderId ? Order::with('items')->find($this->lastOrderId) : null,
        ])->layout('layouts.admin', ['title' => 'POS', 'hidePageHeading' => true]);
    }
}
