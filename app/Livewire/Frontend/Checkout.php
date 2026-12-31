<?php

namespace App\Livewire\Frontend;

use App\Concerns\LimitsSubmissions;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\Transaction;
use App\Services\OrderPlacement;
use App\Support\Cart;
use App\Support\OrderLog;
use App\Support\PaymentMethods;
use App\Support\UrlStructure;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * The /checkout page — the session cart's orderable lines plus a customer
 * form. Submitting turns the cart into an Order through the same server-side
 * pipeline as the order API (App\Services\OrderPlacement), then clears the
 * cart and bounces to the order confirmation page. The shop being disabled
 * stops checkout entirely (503), matching the order API's behaviour.
 *
 * Open to guests: a signed-in shopper has their details prefilled and never
 * retypes them, while a guest fills the form in themselves. Both end up owned
 * by an account — OrderPlacement resolves it from the submitted email — so the
 * two paths differ only in who has to type.
 */
class Checkout extends Component
{
    use LimitsSubmissions;

    /** Coupon checks one IP may make a minute. */
    public const COUPON_CHECKS_PER_MINUTE = 15;

    public array $items = [];

    public int $count = 0;

    public float $subtotal = 0;

    public float $vat = 0;

    public float $total = 0;

    public bool $vatEnabled = false;

    public string $vatLabel = '';

    public string $customer_name = '';

    public string $customer_email = '';

    public string $customer_phone = '';

    public string $shipping_address = '';

    public string $payment_method = 'cod';

    /** Manual payment (bKash/Nagad/Rocket send-money): the number it was sent from and its TrxID. */
    public string $payer_number = '';

    public string $trx_id = '';

    public ?int $shipping_method_id = null;

    public array $shippingMethods = [];

    public string $shipping = '0';

    public string $shippingLabel = '';

    public string $notes = '';

    public string $coupon_code = '';

    /** What the typed coupon takes off; only for show, placement works it out again. */
    #[Locked]
    public float $discount = 0;

    public array $paymentMethods = [];

    /**
     * Whether the shopper is checking out signed in. Decides only how the form
     * is presented — a prefilled form with no hint, or an empty one that says
     * an account is being made from the email — never whether the order is
     * allowed (see the class docblock).
     */
    public bool $signedIn = false;

    public function mount(): void
    {
        $this->paymentMethods = PaymentMethods::available();

        $this->shippingMethods = ShippingMethod::active()
            ->orderBy('cost')
            ->get()
            ->map(fn (ShippingMethod $method) => [
                'id' => $method->id,
                'name' => $method->name,
                'is_default' => $method->is_default,
                'cost' => (float) $method->cost,
                'label' => $method->cost > 0
                    ? format_money($method->cost)
                    : __('Free'),
            ])
            ->values()
            ->all();

        // A signed-in shopper never retypes their own details. A guest starts
        // from an empty form instead — theirs to fill in, and the account that
        // order creates is keyed off whatever they type.
        $user = auth()->user();

        $this->signedIn = $user !== null;

        if ($user) {
            $this->customer_name = $user->name;
            $this->customer_email = $user->email;
        }

        $this->refresh();
    }

    private function cartHasDigital(): bool
    {
        return Cart::lines()->contains(fn (array $line) => $line['product']->isDigital());
    }

    #[On('cart-updated')]
    public function refresh(): void
    {
        $this->items = Cart::lines()->map(fn (array $line) => [
            'key' => $line['key'],
            'attributes' => $line['attributes'],
            'options_label' => Cart::optionsLabel($line['attributes']),
            'product_id' => $line['product_id'],
            'name' => $line['product']->name,
            'url' => UrlStructure::url('product', $line['product']->slug),
            'image' => $line['product']->featured_image,
            'unit_price_label' => format_money($line['unit_price']),
            'discount_label' => $line['discount_price'] !== null
                ? format_money($line['discount_price'])
                : null,
            'line_total_label' => format_money($line['line_total']),
            'quantity' => $line['quantity'],
        ])->all();

        $this->count = (int) collect($this->items)->sum('quantity');
        $this->subtotal = Cart::subtotal();

        // Cash on Delivery is withdrawn while a digital product is in the cart.
        $this->paymentMethods = PaymentMethods::availableFor($this->cartHasDigital());

        if (! array_key_exists($this->payment_method, $this->paymentMethods)) {
            $this->payment_method = (string) array_key_first($this->paymentMethods);
        }

        $this->vatEnabled = Setting::vatEnabled();
        $this->vatLabel = Setting::vatLabel();

        // Pre-select the admin's default shipping method (the cheapest when
        // none is marked), so the summary always has a concrete shipping figure.
        if ($this->shipping_method_id === null && ! empty($this->shippingMethods)) {
            $default = collect($this->shippingMethods)->firstWhere('is_default', true);

            $this->shipping_method_id = ($default ?? $this->shippingMethods[0])['id'];
        }

        $this->checkCoupon();
    }

    /**
     * Checks the coupon as soon as the shopper stops typing, so the discount — or
     * what is wrong with the code — shows before the order is placed.
     */
    public function updatedCouponCode(): void
    {
        $key = 'checkout-coupon:'.request()->ip();

        // Without a limit this would be a quick way to guess working codes.
        if (filled($this->coupon_code) && RateLimiter::tooManyAttempts($key, self::COUPON_CHECKS_PER_MINUTE)) {
            $this->resetValidation('coupon_code');
            $this->discount = 0;
            $this->reprice();
            $this->addError('coupon_code', __('Too many attempts. Please wait a minute and try again.'));

            return;
        }

        RateLimiter::hit($key);

        $this->checkCoupon();
    }

    private function checkCoupon(): void
    {
        $this->resetValidation('coupon_code');
        $this->discount = 0;

        try {
            [, $this->discount] = app(OrderPlacement::class)->applyCoupon(
                $this->coupon_code,
                $this->subtotal,
                Cart::lines()->map(fn (array $line) => [
                    'product_id' => $line['product_id'],
                    'is_discounted' => $line['discount_price'] !== null,
                ]),
                auth()->user()?->email,
                auth()->id(),
            );
        } catch (ValidationException $e) {
            $this->addError('coupon_code', $e->errors()['coupon_code'][0] ?? '');
        }

        $this->reprice();
    }

    /** The summary's figures, worked out the way OrderPlacement does. */
    private function reprice(): void
    {
        $taxable = round($this->subtotal - $this->discount, 2);

        $this->vat = Setting::vatFor($taxable);
        [$this->shippingLabel, $this->shipping] = $this->currentShipping();
        $this->total = round($taxable + $this->vat + (float) $this->shipping, 2);
    }

    /**
     * A field's validation message goes away once the shopper fills it in;
     * placing the order checks everything again.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['customer_name', 'customer_email', 'customer_phone', 'shipping_address'], true)
            && filled($this->{$property})) {
            $this->resetValidation($property);
        }
    }

    /**
     * Picking a different shipping method re-prices the summary straight away.
     */
    public function updatedShippingMethodId(): void
    {
        $this->reprice();
    }

    /**
     * The selected method's [label, cost] — [null, 0] when nothing is selected
     * (or no methods are configured at all).
     *
     * @return array{0: string, 1: float}
     */
    private function currentShipping(): array
    {
        $method = collect($this->shippingMethods)->firstWhere('id', $this->shipping_method_id);

        if (! $method) {
            return ['', 0.0];
        }

        return [$method['name'], $method['cost']];
    }

    public function placeOrder()
    {
        if (! (bool) Setting::get('shop_enabled', true)) {
            OrderLog::rejected('shop is closed for new orders', ['email' => $this->customer_email]);
            abort(503, 'The shop is currently closed for new orders.');
        }

        $lines = Cart::lines();

        if ($lines->isEmpty()) {
            OrderLog::rejected('cart is empty', ['email' => $this->customer_email]);
            $this->addError('cart', __('Your cart is empty.'));

            return;
        }

        // Any cart line that can't be resolved into an orderable line — a
        // product that went inactive, an upcoming product, or a variant
        // combination that vanished — blocks checkout so the shopper revisits
        // their cart.
        if (array_diff_key(Cart::items(), $lines->pluck('key')->flip()->all()) !== []) {
            OrderLog::rejected('cart has items that are no longer orderable', [
                'email' => $this->customer_email,
                'missing' => implode(',', array_keys(array_diff_key(Cart::items(), $lines->pluck('key')->flip()->all()))),
            ]);
            $this->addError('cart', __('Some items in your cart are no longer available. Remove them and try again.'));

            return;
        }

        try {
            $validated = $this->validate([
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'required|email|max:255',
                'customer_phone' => 'required|string|max:30',
                'shipping_address' => 'required|string|max:2000',
                'shipping_method_id' => ['nullable', 'integer', Rule::exists('shipping_methods', 'id')->where('status', 'active')],
                'payment_method' => ['required', 'string', Rule::in(array_keys(PaymentMethods::availableFor($this->cartHasDigital())))],
                'notes' => 'nullable|string|max:1000',
                'coupon_code' => 'nullable|string|max:50',
            ]);
        } catch (ValidationException $e) {
            // Only the field names — the values are the shopper's personal details.
            OrderLog::invalid(array_keys($e->errors()), ['email' => $this->customer_email, 'payment_method' => $this->payment_method]);

            throw $e;
        }

        if (! $this->withinSubmissionLimit('orders', 10, 60, 'cart')) {
            return;
        }

        $paymentMeta = null;

        if (PaymentMethods::isManual($validated['payment_method'])) {
            $manual = $this->validate([
                'payer_number' => 'required|string|max:30',
                'trx_id' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
            ], [
                'trx_id.regex' => __('The TrxID may only contain letters and numbers.'),
            ]);

            $trxId = strtoupper($manual['trx_id']);

            // The same TrxID can only pay for one order.
            if (Transaction::where('meta->trx_id', $trxId)->exists()) {
                OrderLog::payment('duplicate_trx', null, ['trx_id' => $trxId, 'email' => $this->customer_email, 'payment_method' => $validated['payment_method']]);
                $this->addError('trx_id', __('This TrxID has already been used on another order.'));

                return;
            }

            $paymentMeta = ['trx_id' => $trxId, 'payer_number' => $manual['payer_number']];
        }

        try {
            $order = app(OrderPlacement::class)->placeProducts(
                $lines->map(fn (array $line) => [
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'attributes' => $line['attributes'],
                ])->all(),
                [
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'shipping_address' => $validated['shipping_address'],
                    'payment_method' => $validated['payment_method'],
                    'payment_meta' => $paymentMeta,
                    'notes' => $validated['notes'] !== '' ? $validated['notes'] : null,
                ],
                $validated['coupon_code'] !== '' ? $validated['coupon_code'] : null,
                $validated['shipping_method_id'],
            );
        } catch (ValidationException $e) {
            // Already written to the orders log by OrderPlacement.
            if (isset($e->errors()['coupon_code'])) {
                $this->discount = 0;
                $this->reprice();
            }

            foreach ($e->errors() as $field => $messages) {
                // The page shows cart problems in one place, under 'cart'.
                $this->addError($field === 'items' ? 'cart' : $field, $messages[0] ?? '');
            }

            return;
        } catch (Throwable $e) {
            // Logged with its cause by OrderPlacement. The shopper gets a message
            // and a cart that is still full, not a white 500 page.
            $this->addError('cart', __('Something went wrong while placing your order. Please try again, or contact us if it keeps happening.'));

            return;
        }

        // No `cart-updated` event here: this very component listens for it and would
        // re-render the empty-cart state for a moment before the redirect below lands.
        // The confirmation page is a full page load, so the header badge picks up
        // the emptied cart on its own.
        Cart::clear();
        session()->flash('placed_order', $order->order_number);
        // One-shot flag for the confirmation page's GA4 purchase event, so a
        // reload of the receipt cannot fire it a second time.
        session()->flash('track_purchase', true);

        return redirect()->route('checkout.confirmation', $order->order_number);
    }

    public function render()
    {
        return view('livewire.frontend.checkout');
    }
}
