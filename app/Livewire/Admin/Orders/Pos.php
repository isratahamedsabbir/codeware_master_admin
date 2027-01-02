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
use App\Support\AdminAccess;
use App\Support\AdminActivity;
use App\Support\PaymentMethods;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Session;
use Livewire\Component;

/**
 * Point of sale: staff pick products from a grid (or scan a barcode), build a
 * cart, take the customer's details (optional — walk-in by default) and a
 * payment (one method or split over several), and the sale becomes an order
 * through the same OrderPlacement pipeline as checkout, with source "pos".
 *
 * The sale being built is kept in the session, so a refresh or a wrong click away
 * from the page does not lose it.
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
    #[Session]
    public array $cart = [];

    /** Product whose option combinations are being picked (null = none open). */
    public ?int $pickingProductId = null;

    #[Session]
    public string $customerName = '';

    #[Session]
    public string $customerPhone = '';

    #[Session]
    public string $customerEmail = '';

    /** Typed into the customer panel to find someone who has bought before. */
    public string $customerLookup = '';

    /** The customer ID (USR-…) of the account the fields were filled from; informational. */
    #[Session]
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

    #[Session]
    public string $coupon = '';

    #[Session]
    public string $discount = '';

    /** 'amount' or 'percent' — what the Discount box means. */
    #[Session]
    public string $discountType = 'amount';

    #[Session]
    public string $extraCharge = '';

    public string $received = '';

    #[Session]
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

    // ── Recent sales ──
    public bool $showRecent = false;

    public function mount(): void
    {
        $this->paymentMethod = array_key_first(PaymentMethods::available()) ?? PaymentMethods::COD;
        $this->refundMethod = $this->paymentMethod;

        // A product taken off sale since the cart was kept cannot be rung up.
        $sellable = $this->sellable()->whereKey(array_column($this->cart, 'product_id'))->pluck('id')->all();
        $this->cart = array_values(array_filter($this->cart, fn ($line) => in_array($line['product_id'], $sellable, true)));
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
                        $this->dispatch('notify', message: 'This option is out of stock', type: 'error');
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
        } elseif ($matches->isEmpty()) {
            $this->dispatch('notify', message: "Nothing found for \"{$term}\"", type: 'error');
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
            $this->dispatch('notify', message: 'This product is out of stock', type: 'error');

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
            $this->dispatch('notify', message: 'This option is out of stock', type: 'error');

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
                    $this->dispatch('notify', message: "Only {$stock} in stock", type: 'error');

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
                    $this->dispatch('notify', message: "Only {$stock} in stock", type: 'error');

                    return;
                }

                $this->cart[$i]['quantity'] = min(1000, $line['quantity'] + 1);
            }
        }
    }

    /** A typed quantity; returns what the line ended up with, for the box to show. */
    public function setQuantity(string $key, mixed $quantity): int
    {
        foreach ($this->cart as $i => $line) {
            if ($line['key'] !== $key) {
                continue;
            }

            $wanted = (int) $quantity;

            if ($wanted < 1) {
                return $line['quantity'];
            }

            $product = Product::find($line['product_id']);
            $stock = $product ? $this->available($product, $line['attributes']) : null;

            if ($stock !== null && $wanted > $stock) {
                $this->dispatch('notify', message: "Only {$stock} in stock", type: 'error');
            }

            return $this->cart[$i]['quantity'] = max(1, min(1000, $wanted, $stock ?? 1000));
        }

        return 0;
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

    /** Esc: whichever panel is open goes away. */
    public function closePanels(): void
    {
        $this->reset('showHeld', 'showShift', 'showReturn', 'showRecent', 'manualTarget', 'pickingProductId');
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
            $this->dispatch('notify', message: 'Hold or clear the current sale first', type: 'error');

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
        abort_unless(AdminAccess::refunds(), 403);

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

        if ($order->status === 'cancelled') {
            $this->returnOrderId = null;
            $this->addError('returnSearch', 'This order was cancelled, so its items are already back in stock.');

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

    /** "Return" on a recent sale: the return panel, with that order already found. */
    public function returnSale(string $orderNumber): void
    {
        $this->showRecent = false;
        $this->showReturn = true;
        $this->returnSearch = $orderNumber;
        $this->findReturnOrder();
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
     * Money back per unit: the line's price less its share of the order's
     * discount, plus the VAT that was paid on it.
     */
    private function unitRefund(Order $order, $item): float
    {
        $unit = (float) $item->line_total / max(1, $item->quantity);
        $share = (float) $order->subtotal > 0 ? max(0, ((float) $order->subtotal - (float) $order->discount + (float) $order->vat_amount) / (float) $order->subtotal) : 1;

        return round($unit * $share, 2);
    }

    public function submitReturn(): void
    {
        abort_unless(AdminAccess::refunds(), 403);

        $this->validate([
            'refundMethod' => ['required', Rule::in(array_keys(PaymentMethods::available()))],
            'refundReason' => 'nullable|string|max:500',
        ]);

        // The order is locked first, so two tills cannot refund the same item.
        $result = DB::transaction(function (): ?array {
            $order = $this->returnOrderId ? Order::lockForUpdate()->find($this->returnOrderId) : null;

            if (! $order || $order->payment_status !== 'paid' || $order->status === 'cancelled') {
                return null;
            }

            $order->load('items', 'refunds');
            [$rows, $amount] = $this->returnRows($order);

            if ($rows === []) {
                return null;
            }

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

            return [$order, $amount];
        });

        if ($result === null) {
            $this->addError('returnSearch', 'Choose at least one item to return.');

            return;
        }

        [$order, $amount] = $result;

        AdminActivity::log('updated', "POS return: {$amount} refunded on order #{$order->order_number}");

        $this->dispatch('notify', message: 'Refunded '.number_format($amount, 2));
        $this->reset('showReturn', 'returnSearch', 'returnOrderId', 'returnQty', 'refundReason');
        $this->restock = true;
    }

    /**
     * The chosen items that can still come back, and the money for them. Whatever
     * is returned last gets what is left of the order, so no odd cent stays behind
     * from rounding each unit.
     *
     * @return array{0: list<array<string, mixed>>, 1: float}
     */
    private function returnRows(Order $order): array
    {
        $returned = $this->returnedQty($order);
        $rows = [];
        $amount = 0.0;
        $all = true;

        foreach ($order->items as $item) {
            $left = $item->quantity - ($returned[$item->id] ?? 0);
            $qty = min(max(0, (int) ($this->returnQty[$item->id] ?? 0)), $left);
            $all = $all && $qty === $left;

            if ($qty > 0) {
                $line = round($this->unitRefund($order, $item) * $qty, 2);
                $amount += $line;
                $rows[] = ['order_item_id' => $item->id, 'product_id' => $item->product_id, 'name' => $item->item_name, 'variations' => $item->variations, 'quantity' => $qty, 'amount' => $line];
            }
        }

        // An extra charge (delivery, wrapping) is not refunded with the goods.
        $refundable = round((float) $order->total - (float) $order->extra_charge - (float) $order->shipping_cost - $order->refundedTotal(), 2);

        return [$rows, $rows === [] ? 0.0 : max(0.0, $all ? $refundable : min(round($amount, 2), $refundable))];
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
                'name' => $product->getTranslation('name', 'en', false) ?: $product->getTranslation('name', 'bn', false),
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

    /** The address the sale is placed under; the reserved .invalid one stands for "no email". */
    private function saleEmail(): string
    {
        return trim($this->customerEmail) ?: 'walk-in@pos.invalid';
    }

    /**
     * What the typed coupon takes off this cart, checked by the rules the order
     * itself is placed with. A reason it does not apply goes in `error`.
     *
     * @return array{amount: float, error: ?string}
     */
    private function couponPreview(Collection $lines, float $subtotal): array
    {
        if (trim($this->coupon) === '' || $lines->isEmpty()) {
            return ['amount' => 0.0, 'error' => null];
        }

        try {
            [, $amount] = app(OrderPlacement::class)->applyCoupon(
                $this->coupon,
                $subtotal,
                $lines->map(fn (array $l) => ['product_id' => $l['product_id'], 'is_discounted' => $l['discounted']]),
                $this->saleEmail(),
            );

            return ['amount' => round((float) $amount, 2), 'error' => null];
        } catch (ValidationException $e) {
            return ['amount' => 0.0, 'error' => collect($e->errors())->flatten()->first()];
        }
    }

    /**
     * The one place a sale is added up, for the screen and for the order: VAT is
     * charged on what is left after every discount; an extra charge carries none.
     *
     * @return array{discount: float, vat: float, total: float}
     */
    private function settle(float $subtotal, float $coupon, float $manual, float $charge): array
    {
        $discount = round($coupon + min($manual, max(0, $subtotal - $coupon)), 2);
        $vat = Setting::vatFor(round($subtotal - $discount, 2));

        return ['discount' => $discount, 'vat' => $vat, 'total' => round($subtotal - $discount + $vat + $charge, 2)];
    }

    /** Whether any of this sale is paid in cash, so there is money to count and change to give. */
    private function takesCash(): bool
    {
        return $this->markPaid && ($this->splits === []
            ? $this->paymentMethod === PaymentMethods::COD
            : collect($this->splits)->contains('method', PaymentMethods::COD));
    }

    /**
     * @return array{subtotal: float, line_discount: float, manual: float, coupon: float, coupon_error: ?string, discount: float, vat: float, charge: float, total: float, change: float, cash_due: float}
     */
    private function totals(Collection $lines): array
    {
        $subtotal = round($lines->sum('total'), 2);
        $lineDiscount = round($lines->sum('line_discount'), 2);
        $afterLines = $subtotal - $lineDiscount;
        $entered = max(0, (float) $this->discount);
        $saleDiscount = $this->discountType === 'percent'
            ? round($afterLines * min(100, $entered) / 100, 2)
            : min($afterLines, round($entered, 2));
        $manual = round($lineDiscount + $saleDiscount, 2);
        $charge = $lines->isEmpty() ? 0.0 : max(0, round((float) $this->extraCharge, 2));
        $coupon = $this->couponPreview($lines, $subtotal);
        $settled = $this->settle($subtotal, $coupon['amount'], $manual, $charge);

        // The cash the customer hands over covers the whole sale, or just the
        // cash part of a split payment.
        $cashDue = $settled['total'];

        if ($this->splits !== [] && $this->markPaid) {
            $cashDue = round(collect($this->splits)->where('method', PaymentMethods::COD)->sum(fn ($s) => (float) ($s['amount'] ?: 0)), 2);
        }

        return $settled + [
            'subtotal' => $subtotal,
            'line_discount' => $lineDiscount,
            'manual' => $manual,
            'coupon' => $coupon['amount'],
            'coupon_error' => $coupon['error'],
            'charge' => $charge,
            'cash_due' => $cashDue,
            'change' => $this->received !== '' ? round((float) $this->received - $cashDue, 2) : 0.0,
        ];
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

        if ($totals['coupon_error'] !== null) {
            $this->addError('cart', $totals['coupon_error']);

            return;
        }

        if ($this->takesCash() && $this->received !== '' && $totals['change'] < 0) {
            $this->addError('cart', 'The cash received is '.number_format(abs($totals['change']), 2).' short.');

            return;
        }

        // A sale on credit needs someone to collect it from.
        if (! $this->markPaid && (trim($this->customerName) === '' || trim($this->customerPhone) === '')) {
            $this->addError('cart', 'Add the customer\'s name and phone for a sale that is not paid yet.');

            return;
        }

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

        // All of it or none: a sale that turns out short of stock leaves no order behind.
        try {
            $order = DB::transaction(function () use ($placement, $parts, $paymentMeta, $totals) {
                $order = $placement->placeProducts(
                    collect($this->cart)->map(fn (array $l) => ['product_id' => $l['product_id'], 'quantity' => $l['quantity'], 'attributes' => $l['attributes']])->all(),
                    [
                        // With an email the sale creates (or finds) that customer's account,
                        // so a blank name falls back to the part before the @.
                        'customer_name' => trim($this->customerName) ?: (trim($this->customerEmail) !== '' ? Str::before(trim($this->customerEmail), '@') : 'Walk-in customer'),
                        // A walk-in has no address on file: the reserved .invalid
                        // domain is skipped by OrderPlacement, so no account or mail.
                        'customer_email' => $this->saleEmail(),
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

                // The cashier's own discounts and charge go on top of the coupon.
                // The customer was told this total, so an order that comes to
                // anything else (a price changed a moment ago) is not placed.
                $settled = $this->settle((float) $order->subtotal, (float) $order->discount, $totals['manual'], $totals['charge']);

                if (abs($settled['total'] - $totals['total']) > 0.01) {
                    throw ValidationException::withMessages(['cart' => 'A price has just changed. Check the new total and place the sale again.']);
                }

                $order->update([
                    'discount' => $settled['discount'],
                    'vat_amount' => $settled['vat'],
                    'extra_charge' => $totals['charge'],
                    'total' => $settled['total'],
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
                        'amount' => $settled['total'],
                        'status' => $this->markPaid ? 'success' : null,
                        'paid_at' => $this->markPaid ? now() : null,
                    ], fn ($v) => $v !== null));
                }

                // Locks the products and refuses the sale when another till took the last one.
                Stock::takeFor($order);

                return $order;
            });
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->addError('cart', $messages[0] ?? 'The order could not be placed.');
            }

            return;
        }

        AdminActivity::log('created', "POS sale: order #{$order->order_number}");

        $this->lastOrderId = $order->id;
        $this->lastTendered = $this->takesCash() && $this->received !== '' ? round((float) $this->received, 2) : null;
        $this->lastChange = $this->lastTendered !== null ? round($this->lastTendered - $totals['cash_due'], 2) : null;
        $this->cart = [];
        $this->reset('customerName', 'customerPhone', 'customerEmail', 'customerCode', 'customerLookup', 'coupon', 'discount', 'extraCharge', 'received', 'notes', 'splits', 'payerNumber', 'trxId', 'markPaid');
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

        $returnOrder = $this->showReturn && $this->returnOrderId && AdminAccess::refunds() ? Order::with('items', 'refunds')->find($this->returnOrderId) : null;
        $returned = $returnOrder ? $this->returnedQty($returnOrder) : [];
        $refundDue = $returnOrder ? $this->returnRows($returnOrder)[1] : 0.0;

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
            'recentShifts' => $this->showShift ? PosShift::with('user')->whereNotNull('closed_at')
                ->when(! AdminAccess::allows(auth()->user(), ['reports'], 'view'), fn ($q) => $q->where('user_id', auth()->id()))
                ->latest('id')->limit(5)->get() : collect(),
            'heldSales' => PosHeldSale::with('user')->latest('id')->get(),
            'customerMatches' => $customerMatches,
            'userMatches' => $userMatches,
            'userPhones' => $userPhones,
            'returnOrder' => $returnOrder,
            'returnedQty' => $returned,
            'refundDue' => $refundDue,
            'mayRefund' => AdminAccess::refunds(),
            'seesOrders' => AdminAccess::allows(auth()->user(), ['orders'], 'view'),
            'takesCash' => $this->takesCash(),
            'recentSales' => $this->showRecent ? Order::with('cashier', 'refunds')->withSum('items', 'quantity')->where('source', 'pos')->latest('id')->limit(20)->get() : collect(),
        ])->layout('layouts.admin', ['title' => 'POS', 'hidePageHeading' => true]);
    }
}
