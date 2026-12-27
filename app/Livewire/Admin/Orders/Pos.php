<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use App\Models\OrderRefund;
use App\Models\PosHeldSale;
use App\Models\PosShift;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\OrderPlacement;
use App\Support\AdminActivity;
use App\Support\PaymentMethods;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Point of sale: staff pick products from a grid (or scan a barcode), build a
 * cart, take the customer's details (optional — walk-in by default) and a
 * payment (one method or split over several), and the sale becomes an order
 * through the same OrderPlacement pipeline as checkout, with source "pos".
 *
 * Around the sale: parked carts (hold / resume), a cash-register shift with a
 * Z-report, returns with restocking, and stock that actually goes down.
 */
class Pos extends Component
{
    public string $search = '';

    public string $categoryId = '';

    public string $brandId = '';

    public int $limit = 48;

    /** @var array<int, array{key: string, product_id: int, attributes: array<string, string>, quantity: int, discount: string}> */
    public array $cart = [];

    /** Product whose option combinations are being picked (null = none open). */
    public ?int $pickingProductId = null;

    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerEmail = '';

    /** Typed into the customer panel to find someone who has bought before. */
    public string $customerLookup = '';

    /** The customer ID (USR-…) of the account the fields were filled from; informational. */
    public string $customerCode = '';

    public string $paymentMethod = '';

    /** Pay with several methods at once: [{method, amount}]. Empty = one method. */
    public array $splits = [];

    public bool $markPaid = true;

    /** Send Money (a manual wallet method): the number the money came from and its TrxID. */
    public string $payerNumber = '';

    public string $trxId = '';

    /** Which payment the Send Money modal is asking about: 'single', or a split row number. Null = closed. */
    public ?string $manualTarget = null;

    public string $coupon = '';

    public string $discount = '';

    /** 'amount' or 'percent' — what the Discount box means. */
    public string $discountType = 'amount';

    public string $extraCharge = '';

    public string $received = '';

    public string $notes = '';

    public ?int $lastOrderId = null;

    /** Cash handed over / change due on the sale just completed, for its receipt. */
    public ?float $lastTendered = null;

    public ?float $lastChange = null;

    // ── Held sales ──
    public bool $showHeld = false;

    public string $holdLabel = '';

    // ── Register / shift ──
    public bool $showShift = false;

    public string $openingCash = '';

    public string $countedCash = '';

    public string $shiftNote = '';

    public ?int $lastShiftId = null;

    // ── Returns ──
    public bool $showReturn = false;

    public string $returnSearch = '';

    public ?int $returnOrderId = null;

    /** @var array<int, int|string> order_item_id => quantity coming back */
    public array $returnQty = [];

    public string $refundMethod = '';

    public string $refundReason = '';

    public bool $restock = true;

    public function mount(): void
    {
        $this->paymentMethod = array_key_first(PaymentMethods::available()) ?? PaymentMethods::COD;
        $this->refundMethod = $this->paymentMethod;
    }

    /** Picking a Send Money method asks for the sender number + TrxID in a modal. */
    public function updatedPaymentMethod(string $value): void
    {
        if ($this->splits === [] && PaymentMethods::isManual($value)) {
            $this->manualTarget = 'single';
        }
    }

    public function updatedSplits(mixed $value, ?string $key = null): void
    {
        if ($key !== null && str_ends_with($key, '.method') && PaymentMethods::isManual((string) $value)) {
            $this->manualTarget = (string) strtok($key, '.');
        }
    }

    public function openManual(string $target): void
    {
        $this->manualTarget = $target;
    }

    public function closeManual(): void
    {
        $this->manualTarget = null;
    }

    public function saveManual(): void
    {
        if ($this->manualTarget === null) {
            return;
        }

        [$payer, $trx] = $this->manualFields($this->manualTarget);

        $this->validate([
            $payer => 'required|string|max:30',
            $trx => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
        ], ['*.regex' => 'The TrxID may only contain letters and numbers.'], [
            $payer => 'sender number', $trx => 'TrxID',
        ]);

        $this->manualTarget = null;
    }

    /** @return array{0: string, 1: string} property paths of the sender number and TrxID */
    private function manualFields(string $target): array
    {
        return $target === 'single' ? ['payerNumber', 'trxId'] : ["splits.{$target}.payer_number", "splits.{$target}.trx_id"];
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

    /** What the till can ring up — digital downloads are sold online only. */
    private function sellable(): Builder
    {
        return Product::active()->physical()->where('is_upcoming', false);
    }

    /**
     * Enter in the search box: adds the product when the search narrows to one.
     * A barcode scanner types the code and presses Enter, so an exact barcode
     * (then SKU, then an option's own SKU) wins and rings the item up without
     * touching the mouse.
     */
    public function addFirst(): void
    {
        $term = trim($this->search);

        if ($term === '') {
            return;
        }

        $base = $this->sellable();

        $exact = (clone $base)->where(fn ($w) => $w->where('barcode', $term)->orWhere('sku', $term))
            ->orderByRaw('barcode = ? desc', [$term])->first();

        if ($exact) {
            $this->addProduct($exact->id);
            $this->search = '';

            return;
        }

        // An option combination with its own SKU: add that combination directly.
        $withVariant = (clone $base)->where('variations', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], json_encode($term, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)).'%')->limit(5)->get();

        foreach ($withVariant as $product) {
            foreach ($product->visibleVariations() as $row) {
                if (($row['sku'] ?? null) === $term) {
                    $this->newSale();
                    $attributes = array_map('strval', $row['attributes'] ?? []);

                    if (! $product->variationInStock($attributes)) {
                        $this->dispatch('notify', message: 'This option is out of stock');
                    } else {
                        $this->pushLine($product->id, $attributes);
                    }

                    $this->search = '';

                    return;
                }
            }
        }

        $matches = (clone $base)->where(fn ($w) => $w
            ->where('name->en', 'like', "%{$term}%")
            ->orWhere('name->bn', 'like', "%{$term}%")
            ->orWhere('sku', 'like', "%{$term}%")
            ->orWhere('barcode', 'like', "%{$term}%"))
            ->limit(2)->get();

        if ($matches->count() === 1) {
            $this->addProduct($matches->first()->id);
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

        $product = $this->sellable()->findOrFail($productId);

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
        $product = $this->sellable()->findOrFail((int) $this->pickingProductId);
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

    /** Units of this product / option on the shelf; null for a download (unlimited). */
    private function available(Product $product, array $attributes): ?int
    {
        if ($product->isDigital()) {
            return null;
        }

        return $attributes !== [] ? (int) ($product->variationRow($attributes)['quantity'] ?? 0) : (int) $product->quantity;
    }

    private function pushLine(int $productId, array $attributes): void
    {
        ksort($attributes);
        $key = $productId.':'.md5(json_encode($attributes));
        $product = Product::find($productId);
        $stock = $product ? $this->available($product, $attributes) : null;

        foreach ($this->cart as $i => $line) {
            if ($line['key'] === $key) {
                if ($stock !== null && $line['quantity'] >= $stock) {
                    $this->dispatch('notify', message: "Only {$stock} in stock");

                    return;
                }

                $this->cart[$i]['quantity'] = min(1000, $line['quantity'] + 1);

                return;
            }
        }

        $this->cart[] = ['key' => $key, 'product_id' => $productId, 'attributes' => $attributes, 'quantity' => 1, 'discount' => ''];
    }

    public function increment(string $key): void
    {
        foreach ($this->cart as $i => $line) {
            if ($line['key'] === $key) {
                $product = Product::find($line['product_id']);
                $stock = $product ? $this->available($product, $line['attributes']) : null;

                if ($stock !== null && $line['quantity'] >= $stock) {
                    $this->dispatch('notify', message: "Only {$stock} in stock");

                    return;
                }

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

    /** A quick percent discount; tapping the active preset again removes it. */
    public function applyPercent(int $percent): void
    {
        if ($this->discountType === 'percent' && (float) $this->discount === (float) $percent) {
            $this->discount = '';

            return;
        }

        $this->discountType = 'percent';
        $this->discount = (string) $percent;
    }

    public function clearAdjustments(): void
    {
        $this->reset('coupon', 'discount', 'extraCharge');
        $this->discountType = 'amount';
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->reset('coupon', 'discount', 'extraCharge', 'received', 'splits', 'payerNumber', 'trxId', 'manualTarget');
        $this->discountType = 'amount';
    }

    // ───────────────────────── Customer lookup ─────────────────────────

    /** Fills the customer fields from someone who has bought here before. */
    public function pickCustomer(int $orderId): void
    {
        $order = Order::find($orderId);

        if (! $order) {
            return;
        }

        $this->customerName = $order->customer_name === 'Walk-in customer' ? '' : (string) $order->customer_name;
        $this->customerPhone = $order->customer_phone === 'N/A' ? '' : (string) $order->customer_phone;
        $this->customerEmail = str_ends_with((string) $order->customer_email, '.invalid') ? '' : (string) $order->customer_email;
        $this->customerLookup = '';
    }

    /** Changing the email means it is no longer the picked account's details. */
    public function updatedCustomerEmail(): void
    {
        $this->customerCode = '';
    }

    /**
     * Fills the customer fields from a registered account (found by customer ID,
     * name or email): name and email from the account, phone from their latest
     * order — accounts keep no phone of their own.
     */
    public function pickUser(int $userId): void
    {
        $user = User::find($userId);

        if (! $user) {
            return;
        }

        $this->customerName = (string) $user->name;
        $this->customerEmail = (string) $user->email;
        $this->customerPhone = (string) (Order::where('user_id', $user->id)->where('customer_phone', '!=', 'N/A')->latest('id')->value('customer_phone') ?? '');
        $this->customerCode = (string) $user->code;
        $this->customerLookup = '';
    }

    /** Enter in the lookup box: an exact customer ID (or a single match) fills the form. */
    public function findCustomer(): void
    {
        $term = trim($this->customerLookup);

        if ($term === '') {
            return;
        }

        $user = User::where('code', strtoupper($term))->first();

        if (! $user) {
            $matches = $this->userMatches($term);
            $user = $matches->count() === 1 ? $matches->first() : null;
        }

        if ($user) {
            $this->pickUser($user->id);
        } else {
            $this->addError('customerLookup', 'No customer found for "'.$term.'".');
        }
    }

    /** @return Collection<int, User> accounts whose ID, name or email contains the term */
    private function userMatches(string $term): Collection
    {
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';

        return User::where(fn ($q) => $q->where('code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('email', 'like', $like))
            ->orderByRaw('code = ? desc', [strtoupper($term)])
            ->limit(5)
            ->get();
    }

    // ───────────────────────── Split payment ─────────────────────────

    public function toggleSplit(): void
    {
        if ($this->splits !== []) {
            $this->splits = [];

            return;
        }

        $methods = array_keys(PaymentMethods::available());
        $total = $this->totals($this->lines())['total'];

        $this->splits = [
            ['method' => $this->paymentMethod, 'amount' => $total > 0 ? (string) $total : ''],
            ['method' => $methods[1] ?? $this->paymentMethod, 'amount' => ''],
        ];
    }

    public function addSplit(): void
    {
        $this->splits[] = ['method' => $this->paymentMethod, 'amount' => ''];
    }

    public function removeSplit(int $index): void
    {
        unset($this->splits[$index]);
        $this->splits = array_values($this->splits);

        if (count($this->splits) < 2) {
            $this->splits = [];
        }
    }

    /** Puts whatever is still unpaid on a split row. */
    public function fillSplit(int $index): void
    {
        $paid = collect($this->splits)->except($index)->sum(fn ($s) => (float) ($s['amount'] ?: 0));
        $this->splits[$index]['amount'] = (string) max(0, round($this->totals($this->lines())['total'] - $paid, 2));
    }

    // ───────────────────────── Held sales ─────────────────────────

    public function holdSale(): void
    {
        if ($this->cart === []) {
            return;
        }

        PosHeldSale::create([
            'user_id' => auth()->id(),
            'label' => trim($this->holdLabel) ?: (trim($this->customerName) ?: null),
            'cart' => $this->cart,
            'details' => [
                'customerName' => $this->customerName, 'customerPhone' => $this->customerPhone, 'customerEmail' => $this->customerEmail,
                'coupon' => $this->coupon, 'discount' => $this->discount, 'discountType' => $this->discountType,
                'extraCharge' => $this->extraCharge, 'notes' => $this->notes,
            ],
        ]);

        $this->cart = [];
        $this->reset('customerName', 'customerPhone', 'customerEmail', 'customerCode', 'coupon', 'discount', 'extraCharge', 'received', 'notes', 'holdLabel', 'splits');
        $this->discountType = 'amount';
        $this->dispatch('notify', message: 'Sale put on hold');
    }

    public function resumeHeld(int $id): void
    {
        if ($this->cart !== []) {
            $this->dispatch('notify', message: 'Hold or clear the current sale first');

            return;
        }

        $held = PosHeldSale::find($id);

        if (! $held) {
            return;
        }

        $this->newSale();
        $this->cart = collect($held->cart)->map(fn ($l) => $l + ['discount' => ''])->all();

        foreach (($held->details ?? []) as $field => $value) {
            if (property_exists($this, $field)) {
                $this->{$field} = (string) $value;
            }
        }

        $held->delete();
        $this->showHeld = false;
    }

    public function deleteHeld(int $id): void
    {
        PosHeldSale::whereKey($id)->delete();
    }

    // ───────────────────────── Register / shift ─────────────────────────

    public function openShift(): void
    {
        $this->validate(['openingCash' => 'required|numeric|min:0|max:99999999']);

        if (PosShift::openFor(auth()->id())) {
            return;
        }

        $shift = PosShift::create(['user_id' => auth()->id(), 'opening_cash' => round((float) $this->openingCash, 2), 'opened_at' => now()]);
        AdminActivity::log('created', "POS register opened with {$shift->opening_cash}");

        $this->reset('openingCash');
        $this->showShift = false;
        $this->dispatch('notify', message: 'Register opened');
    }

    public function closeShift(): void
    {
        $this->validate(['countedCash' => 'required|numeric|min:0|max:99999999', 'shiftNote' => 'nullable|string|max:500']);

        $shift = PosShift::openFor(auth()->id());

        if (! $shift) {
            return;
        }

        $shift->closed_at = now();
        $expected = $shift->summary()['expected_cash'];
        $counted = round((float) $this->countedCash, 2);

        $shift->update([
            'expected_cash' => $expected,
            'closing_cash' => $counted,
            'difference' => round($counted - $expected, 2),
            'note' => trim($this->shiftNote) ?: null,
            'closed_at' => $shift->closed_at,
        ]);

        AdminActivity::log('updated', "POS register closed (difference {$shift->difference})");

        $this->lastShiftId = $shift->id;
        $this->reset('countedCash', 'shiftNote');
        $this->showShift = false;
        $this->dispatch('notify', message: 'Register closed');
    }

    // ───────────────────────── Returns ─────────────────────────

    public function findReturnOrder(): void
    {
        $this->resetErrorBag('returnSearch');
        $term = trim($this->returnSearch);

        $order = $term === '' ? null : Order::with('items', 'refunds')
            ->where(fn ($q) => $q->where('order_number', $term)->orWhere('order_number', strtoupper($term)))
            ->first();

        if (! $order) {
            $this->returnOrderId = null;
            $this->addError('returnSearch', 'No order with that number.');

            return;
        }

        if ($order->payment_status !== 'paid') {
            $this->returnOrderId = null;
            $this->addError('returnSearch', 'Only a paid order can be returned ('.ucfirst($order->payment_status).').');

            return;
        }

        $this->returnOrderId = $order->id;
        $this->returnQty = $order->items->mapWithKeys(fn ($i) => [$i->id => 0])->all();
        $this->refundMethod = $order->paymentParts()[0]['method'];
    }

    /** What has already come back per order item. @return array<int, int> */
    private function returnedQty(Order $order): array
    {
        $returned = [];

        foreach ($order->refunds as $refund) {
            foreach ($refund->items as $row) {
                $returned[$row['order_item_id']] = ($returned[$row['order_item_id']] ?? 0) + (int) $row['quantity'];
            }
        }

        return $returned;
    }

    /**
     * Money back per unit: the line's price less its share of the order's discount.
     */
    private function unitRefund(Order $order, $item): float
    {
        $unit = (float) $item->line_total / max(1, $item->quantity);
        $share = (float) $order->subtotal > 0 ? max(0, ((float) $order->subtotal - (float) $order->discount) / (float) $order->subtotal) : 1;

        return round($unit * $share, 2);
    }

    public function submitReturn(): void
    {
        $order = $this->returnOrderId ? Order::with('items', 'refunds')->find($this->returnOrderId) : null;

        if (! $order) {
            return;
        }

        $this->validate([
            'refundMethod' => ['required', Rule::in(array_keys(PaymentMethods::available()))],
            'refundReason' => 'nullable|string|max:500',
        ]);

        $returned = $this->returnedQty($order);
        $rows = [];
        $amount = 0.0;

        foreach ($order->items as $item) {
            $qty = max(0, (int) ($this->returnQty[$item->id] ?? 0));
            $qty = min($qty, $item->quantity - ($returned[$item->id] ?? 0));

            if ($qty > 0) {
                $line = round($this->unitRefund($order, $item) * $qty, 2);
                $amount += $line;
                $rows[] = ['order_item_id' => $item->id, 'product_id' => $item->product_id, 'name' => $item->item_name, 'variations' => $item->variations, 'quantity' => $qty, 'amount' => $line];
            }
        }

        if ($rows === []) {
            $this->addError('returnSearch', 'Choose at least one item to return.');

            return;
        }

        $amount = min(round($amount, 2), round((float) $order->total - $order->refundedTotal(), 2));

        DB::transaction(function () use ($order, $rows, $amount) {
            OrderRefund::create([
                'order_id' => $order->id, 'user_id' => auth()->id(), 'amount' => $amount, 'method' => $this->refundMethod,
                'reason' => trim($this->refundReason) ?: null, 'items' => $rows, 'restocked' => $this->restock,
            ]);

            if ($this->restock) {
                foreach ($rows as $row) {
                    $product = $row['product_id'] ? Product::withTrashed()->find($row['product_id']) : null;

                    if ($product && ! $product->isDigital()) {
                        Stock::adjust($product, $row['quantity'], 'return', $row['variations'] ?? [], "Return on {$order->order_number}", null, $order->id);
                    }
                }
            }

            if ($order->fresh('refunds')->refundedTotal() >= round((float) $order->total, 2) - 0.01) {
                $order->update(['payment_status' => 'refunded']);
                $order->transactions()->where('status', 'success')->update(['status' => 'refunded']);
            }
        });

        AdminActivity::log('updated', "POS return: {$amount} refunded on order #{$order->order_number}");

        $this->dispatch('notify', message: 'Refunded '.number_format($amount, 2));
        $this->reset('showReturn', 'returnSearch', 'returnOrderId', 'returnQty', 'refundReason');
        $this->restock = true;
    }

    // ───────────────────────── Sale ─────────────────────────

    /**
     * Cart lines with prices worked out the way OrderPlacement does, so the
     * figures on screen match the order that gets written.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function lines(): Collection
    {
        $products = Product::whereIn('id', collect($this->cart)->pluck('product_id'))->get()->keyBy('id');

        return collect($this->cart)->map(function (array $line, int $index) use ($products) {
            $product = $products->get($line['product_id']);

            if (! $product) {
                return null;
            }

            $attrs = $line['attributes'];
            $unit = $attrs !== [] ? $product->variationPrice($attrs) : (float) $product->price;
            $sale = $product->effectiveDiscount($attrs);
            $price = $sale ?? $unit;
            $total = round($price * $line['quantity'], 2);

            return $line + [
                'index' => $index,
                'name' => $product->getTranslation('name', 'en', false),
                'image' => $product->featured_image,
                'unit' => $unit,
                'price' => $price,
                'discounted' => $sale !== null,
                'total' => $total,
                'line_discount' => min($total, max(0, round((float) ($line['discount'] ?? 0), 2))),
                'available' => $this->available($product, $attrs),
            ];
        })->filter()->values();
    }

    /**
     * @return array{subtotal: float, line_discount: float, discount: float, charge: float, total: float, change: float, cash_due: float}
     */
    private function totals(Collection $lines): array
    {
        $subtotal = round($lines->sum('total'), 2);
        $lineDiscount = round($lines->sum('line_discount'), 2);
        $afterLines = $subtotal - $lineDiscount;
        $entered = max(0, (float) $this->discount);
        $manual = $this->discountType === 'percent'
            ? round($afterLines * min(100, $entered) / 100, 2)
            : min($afterLines, round($entered, 2));
        $discount = round($lineDiscount + $manual, 2);
        $charge = max(0, round((float) $this->extraCharge, 2));
        $total = round($subtotal - $discount + $charge, 2);

        // The cash the customer hands over covers the whole sale, or just the
        // cash part of a split payment.
        $cashDue = $total;

        if ($this->splits !== [] && $this->markPaid) {
            $cashDue = round(collect($this->splits)->where('method', PaymentMethods::COD)->sum(fn ($s) => (float) ($s['amount'] ?: 0)), 2);
        }

        $change = $this->received !== '' ? round((float) $this->received - $cashDue, 2) : 0.0;

        return compact('subtotal', 'discount', 'charge', 'total', 'change') + ['line_discount' => $lineDiscount, 'cash_due' => $cashDue];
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
            'splits.*.method' => ['required', Rule::in(array_keys(PaymentMethods::available()))],
            'splits.*.amount' => 'nullable|numeric|min:0|max:99999999',
        ]);

        if ($this->cart === []) {
            $this->addError('cart', 'Add at least one product.');

            return;
        }

        $lines = $this->lines();

        foreach ($lines as $line) {
            if ($line['available'] !== null && $line['quantity'] > $line['available']) {
                $this->addError('cart', "{$line['name']}: only {$line['available']} in stock.");

                return;
            }
        }

        $totals = $this->totals($lines);

        // Split payment: the parts must add up to the sale.
        $parts = [];

        if ($this->splits !== [] && $this->markPaid) {
            $parts = collect($this->splits)
                ->map(fn ($s, $row) => ['method' => $s['method'], 'amount' => round((float) ($s['amount'] ?: 0), 2), 'row' => $row])
                ->filter(fn ($s) => $s['amount'] > 0)->values()->all();

            if (abs(array_sum(array_column($parts, 'amount')) - $totals['total']) > 0.01) {
                $this->addError('cart', 'The split payments add up to '.number_format(array_sum(array_column($parts, 'amount')), 2).', but the total is '.number_format($totals['total'], 2).'.');

                return;
            }
        }

        // Send Money: the cashier must record who sent it and the TrxID, once per sale.
        $paymentMeta = $this->manualPaymentDetails($parts);

        if ($paymentMeta === false) {
            return;
        }

        if ($parts !== []) {
            foreach ($parts as $i => $part) {
                $parts[$i]['meta'] = $paymentMeta['parts'][$part['row']] ?? null;
            }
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
                    'payment_method' => $parts[0]['method'] ?? $this->paymentMethod,
                    'notes' => $this->notes ?: null,
                    'payment_meta' => $parts !== [] ? ($parts[0]['meta'] ?? null) : ($paymentMeta['single'] ?? null),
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

        // Manual discount (line + sale-wide) and surcharge on top of the coupon, then the total.
        $couponDiscount = round((float) $order->discount, 2);
        $subtotalAfterCoupon = (float) $order->subtotal - $couponDiscount;
        $manualDiscount = min($totals['discount'], max(0, $subtotalAfterCoupon));
        $discount = round($couponDiscount + $manualDiscount, 2);
        $charge = $totals['charge'];
        $total = round((float) $order->subtotal - $discount + (float) $order->vat_amount + (float) $order->shipping_cost + $charge, 2);

        // VAT or a coupon can move the total off what the cashier saw: the
        // last split part absorbs the difference so the parts still add up.
        if ($parts !== []) {
            $diff = round($total - array_sum(array_column($parts, 'amount')), 2);
            $parts[count($parts) - 1]['amount'] = round($parts[count($parts) - 1]['amount'] + $diff, 2);
        }

        DB::transaction(function () use ($order, $discount, $charge, $total, $parts) {
            $order->update([
                'discount' => $discount,
                'extra_charge' => $charge,
                'total' => $total,
                'status' => 'delivered',
                'delivered_at' => now(),
                'payment_status' => $this->markPaid ? 'paid' : 'pending',
                'cashier_id' => auth()->id(),
                'payment_breakdown' => $parts !== [] ? array_map(fn (array $p) => ['method' => $p['method'], 'amount' => $p['amount']], $parts) : null,
            ]);

            $transaction = $order->transactions()->latest()->first();

            if ($parts !== []) {
                foreach ($parts as $i => $part) {
                    $data = ['order_id' => $order->id, 'payment_method' => $part['method'], 'amount' => $part['amount'], 'currency' => $order->currency, 'status' => 'success', 'paid_at' => now(), 'meta' => $part['meta'] ?? null];

                    $i === 0 && $transaction ? $transaction->update($data) : Transaction::create($data);
                }
            } else {
                $transaction?->update(array_filter([
                    'amount' => $total,
                    'status' => $this->markPaid ? 'success' : null,
                    'paid_at' => $this->markPaid ? now() : null,
                ], fn ($v) => $v !== null));
            }

            // Stock goes down with the sale.
            foreach ($order->items as $item) {
                $product = $item->product;

                if ($product && ! $product->isDigital()) {
                    Stock::adjust($product, -$item->quantity, 'sale', $item->variations ?? [], "POS sale {$order->order_number}", null, $order->id);
                }
            }
        });

        AdminActivity::log('created', "POS sale: order #{$order->order_number}");

        $this->lastOrderId = $order->id;
        $this->lastTendered = $this->received !== '' ? round((float) $this->received, 2) : null;
        $this->lastChange = $this->lastTendered !== null ? round($this->lastTendered - $totals['cash_due'], 2) : null;
        $this->cart = [];
        $this->reset('customerName', 'customerPhone', 'customerEmail', 'customerCode', 'customerLookup', 'coupon', 'discount', 'extraCharge', 'received', 'notes', 'splits', 'payerNumber', 'trxId');
        $this->discountType = 'amount';
        $this->dispatch('notify', message: "Order {$order->order_number} placed");
    }

    /**
     * Validates the sender number + TrxID of every Send Money (manual) payment in
     * the sale and returns them as transaction meta: ['single' => meta|null,
     * 'parts' => [splitRow => meta]]. False when something is missing or reused
     * (the errors are already on the form).
     *
     * @param  list<array{method: string, amount: float, row: int}>  $parts
     * @return array{single: ?array<string, string>, parts: array<int, array<string, string>>}|false
     */
    private function manualPaymentDetails(array $parts): array|false
    {
        $targets = []; // field prefix => [payer property path, trx property path]

        if ($parts !== []) {
            foreach ($parts as $part) {
                if (PaymentMethods::isManual($part['method'])) {
                    $targets[$part['row']] = ["splits.{$part['row']}.payer_number", "splits.{$part['row']}.trx_id"];
                }
            }
        } elseif (PaymentMethods::isManual($this->paymentMethod)) {
            $targets['single'] = ['payerNumber', 'trxId'];
        }

        if ($targets === []) {
            return ['single' => null, 'parts' => []];
        }

        $rules = [];

        foreach ($targets as [$payer, $trx]) {
            $rules[$payer] = 'required|string|max:30';
            $rules[$trx] = ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Za-z0-9]+$/'];
        }

        try {
            $this->validate($rules, [
                '*.regex' => 'The TrxID may only contain letters and numbers.',
            ], [
                'payerNumber' => 'sender number', 'trxId' => 'TrxID',
                'splits.*.payer_number' => 'sender number', 'splits.*.trx_id' => 'TrxID',
            ]);
        } catch (ValidationException $e) {
            // Open the modal on the first payment that is missing its details.
            foreach ($targets as $key => [$payer, $trx]) {
                if ($e->validator->errors()->has($payer) || $e->validator->errors()->has($trx)) {
                    $this->manualTarget = (string) $key;
                    break;
                }
            }

            throw $e;
        }

        $meta = [];
        $seen = [];

        foreach ($targets as $key => [$payer, $trx]) {
            $trxId = strtoupper(trim((string) data_get($this, $trx)));

            if (isset($seen[$trxId]) || Transaction::where('meta->trx_id', $trxId)->exists()) {
                $this->manualTarget = (string) $key;
                $this->addError($trx, isset($seen[$trxId]) ? 'This TrxID is entered twice in this sale.' : 'This TrxID has already been used on another order.');

                return false;
            }

            $seen[$trxId] = true;
            $meta[$key] = ['trx_id' => $trxId, 'payer_number' => trim((string) data_get($this, $payer))];
        }

        return ['single' => $meta['single'] ?? null, 'parts' => array_diff_key($meta, ['single' => 1])];
    }

    public function newSale(): void
    {
        $this->lastOrderId = null;
        $this->lastShiftId = null;
    }

    public function render()
    {
        $term = trim($this->search);

        $products = $this->sellable()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name->en', 'like', "%{$term}%")
                ->orWhere('name->bn', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('barcode', 'like', "%{$term}%")))
            ->when($this->categoryId !== '', fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereKey((int) $this->categoryId)))
            ->when($this->brandId !== '', fn ($q) => $q->where('brand_id', (int) $this->brandId))
            ->orderBy('name->en')
            ->limit($this->limit + 1)
            ->get();

        $hasMore = $products->count() > $this->limit;
        $lines = $this->lines();
        $shift = PosShift::openFor((int) auth()->id());

        $lookup = trim($this->customerLookup);
        $customerMatches = $lookup !== '' && mb_strlen($lookup) >= 2
            ? Order::where('customer_phone', '!=', 'N/A')
                ->where(fn ($q) => $q->where('customer_phone', 'like', "%{$lookup}%")->orWhere('customer_name', 'like', "%{$lookup}%")->orWhere('customer_email', 'like', "%{$lookup}%"))
                ->latest('id')->limit(40)->get()->unique('customer_phone')->take(5)->values()
            : collect();

        $userMatches = $lookup !== '' && mb_strlen($lookup) >= 2 ? $this->userMatches($lookup) : collect();
        $userPhones = $userMatches->isEmpty() ? collect() : Order::whereIn('user_id', $userMatches->pluck('id'))->where('customer_phone', '!=', 'N/A')
            ->latest('id')->get(['user_id', 'customer_phone'])->unique('user_id')->pluck('customer_phone', 'user_id');

        $returnOrder = $this->showReturn && $this->returnOrderId ? Order::with('items', 'refunds')->find($this->returnOrderId) : null;
        $returned = $returnOrder ? $this->returnedQty($returnOrder) : [];
        $refundDue = 0.0;

        if ($returnOrder) {
            foreach ($returnOrder->items as $item) {
                $refundDue += $this->unitRefund($returnOrder, $item) * min(max(0, (int) ($this->returnQty[$item->id] ?? 0)), $item->quantity - ($returned[$item->id] ?? 0));
            }

            $refundDue = min(round($refundDue, 2), round((float) $returnOrder->total - $returnOrder->refundedTotal(), 2));
        }

        return view('livewire.admin.orders.pos', [
            'products' => $products->take($this->limit),
            'hasMore' => $hasMore,
            'categories' => ProductCategory::where('status', 'active')
                ->withCount(['products as products_count' => fn ($q) => $q->active()->physical()->where('is_upcoming', false)])
                ->orderBy('name->en')->get()->filter(fn ($c) => $c->products_count > 0)->values(),
            'brands' => ProductBrand::where('status', 'active')
                ->withCount(['products as products_count' => fn ($q) => $q->active()->physical()->where('is_upcoming', false)])
                ->orderBy('name->en')->get()->filter(fn ($b) => $b->products_count > 0)->values(),
            'lines' => $lines,
            'totals' => $this->totals($lines),
            'paymentMethods' => PaymentMethods::available(),
            'picking' => $this->pickingProductId ? Product::find($this->pickingProductId) : null,
            'lastOrder' => $this->lastOrderId ? Order::with('items', 'cashier')->find($this->lastOrderId) : null,
            'shift' => $shift,
            'shiftSummary' => $this->showShift && $shift ? $shift->summary() : null,
            'recentShifts' => $this->showShift ? PosShift::with('user')->whereNotNull('closed_at')->latest('id')->limit(5)->get() : collect(),
            'heldSales' => PosHeldSale::with('user')->latest('id')->get(),
            'customerMatches' => $customerMatches,
            'userMatches' => $userMatches,
            'userPhones' => $userPhones,
            'returnOrder' => $returnOrder,
            'returnedQty' => $returned,
            'refundDue' => $refundDue,
            'minStock' => Setting::productMinStockQuantity(),
        ])->layout('layouts.admin', ['title' => 'POS', 'hidePageHeading' => true]);
    }
}
