<?php

namespace App\Models;

use App\Concerns\HasUniqueCode;
use App\Jobs\SendOrderNotifications;
use App\Support\Outbound;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory, HasUniqueCode, SoftDeletes;

    public const STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    public const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'refunded'];

    /**
     * The normal fulfillment progression, 'cancelled' excluded — used only to
     * compare positions for canBeCancelled() below, not as a display order.
     */
    public const FULFILLMENT_PROGRESSION = ['pending', 'processing', 'shipped', 'delivered'];

    /** Where an order was placed from, as stored in `orders.source` => label. */
    public const SOURCES = [
        'website' => 'Website checkout',
        'landing' => 'Landing page',
        'admin' => 'Admin panel',
        'pos' => 'POS',
        'api' => 'API / app',
        'crm' => 'CRM',
    ];

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? ucfirst((string) $this->source);
    }

    protected $fillable = [
        'user_id', 'order_number', 'customer_name', 'customer_email', 'customer_phone',
        'shipping_address', 'status', 'source', 'payment_method', 'payment_status',
        'currency', 'subtotal', 'coupon_code', 'discount', 'vat_amount', 'vat_rate',
        'shipping_method', 'shipping_cost', 'extra_charge', 'total', 'notes',
        'delivery_boy_id', 'delivered_at', 'cashier_id', 'payment_breakdown',
        'ref',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
            'payment_breakdown' => 'array',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'extra_charge' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Cancelling puts the stock back; reopening a cancelled order takes it
        // again, and is refused when the items have been sold meanwhile. An order
        // from before stock was tracked has no movements and is left alone.
        static::updating(function (Order $order) {
            if (! $order->isDirty('status')) {
                return;
            }

            if ($order->status === 'cancelled') {
                Stock::giveBack($order);
            } elseif ($order->getOriginal('status') === 'cancelled' && StockMovement::where('order_id', $order->id)->exists()) {
                Stock::takeFor($order);
            }
        });

        // A confirmation to the customer and a notification to the admin —
        // both best-effort (see OrderEmailService), so a mail failure never
        // blocks the order itself from being created.
        //
        // Deferred to DB::afterCommit() because the `created` event fires from
        // inside the placement transaction (see App\Services\OrderPlacement):
        // sending here would put a real confirmation in the customer's inbox
        // describing an order that the rollback then erased. Waiting for the
        // commit means the mail can only ever describe a row that survived.
        // Outside a transaction (an order created directly, say) the callback
        // runs inline, so the send is not deferred further than it has to be.
        static::created(function (Order $order) {
            if (Outbound::muted()) {
                return;
            }

            // Queued (not sent here): SMTP/SMS can take seconds and the shopper
            // is waiting on this request. See App\Jobs\SendOrderNotifications.
            DB::afterCommit(fn () => SendOrderNotifications::dispatch($order->id));
        });
    }

    /**
     * The auto-generated ORD-XXXXXXXX order number lives in the existing
     * `order_number` column, not a new `code` column — see HasUniqueCode.
     */
    protected function uniqueCodeColumn(): string
    {
        return 'order_number';
    }

    protected function uniqueCodePrefix(): string
    {
        return 'ORD';
    }

    /** The staff member who rang this sale up at the POS. */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(OrderRefund::class);
    }

    /** How much of the order has been given back so far. */
    public function refundedTotal(): float
    {
        return round((float) $this->refunds->sum('amount'), 2);
    }

    /**
     * What was paid with which method: the split recorded at the POS, else the
     * whole total on the single method.
     *
     * @return array<int, array{method: string, amount: float}>
     */
    public function paymentParts(): array
    {
        if (is_array($this->payment_breakdown) && $this->payment_breakdown !== []) {
            return array_map(fn ($p) => ['method' => (string) $p['method'], 'amount' => round((float) $p['amount'], 2)], $this->payment_breakdown);
        }

        return [['method' => (string) $this->payment_method, 'amount' => round((float) $this->total, 2)]];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * The customer account this order belongs to. Set for every order, including
     * one placed by a guest — App\Services\OrderPlacement resolves the account
     * from the submitted email and creates it when the address is new, so this
     * is null only for orders imported from outside the app.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The delivery rider assigned from Admin → Orders → Show — see the
     * delivery portal (App\Livewire\Delivery\*), which only ever shows a
     * rider the orders assigned to them here.
     */
    public function deliveryBoy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_boy_id');
    }

    /**
     * The account whose referral link this order arrived through, or null for
     * every order placed without one. Distinct from user(): that is who bought,
     * this is who sent them. Set by App\Services\OrderPlacement from the visitor's
     * captured ?ref= (see App\Support\Referral), and nulled by the FK if that
     * account is ever deleted — so `referrer` is null then, while `ref` keeps
     * the id of the account that is gone.
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ref');
    }

    /**
     * Whether the assigned rider can still complete this order — not once
     * it's already delivered or has been cancelled.
     */
    public function isAwaitingDelivery(): bool
    {
        return ! in_array($this->status, ['delivered', 'cancelled'], true);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopePaymentStatus(Builder $query, string $status): Builder
    {
        return $query->where('payment_status', $status);
    }

    public function scopePaymentMethod(Builder $query, string $method): Builder
    {
        return $query->where('payment_method', $method);
    }

    /**
     * Every order this customer account can see — the ones attached to it
     * (user_id), plus any still-unattached order carrying their email. That
     * second clause is a backstop, not the main path: orders placed by a guest
     * are attached at placement (App\Services\OrderPlacement), so it only
     * reaches orders that predate that, were imported with no owner, or whose
     * email belonged to an unverified account at the time.
     *
     * An email match only counts once the account has proven the address: anyone
     * can register with, or switch to, an address that isn't theirs.
     */
    public function scopeForCustomer(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->id)
                ->when($user->hasVerifiedEmail(), fn (Builder $q1) => $q1
                    ->orWhere(fn (Builder $q2) => $q2->whereNull('user_id')->where('customer_email', $user->email)));
        });
    }

    /**
     * True when this order belongs to the given customer account — either
     * attached directly, or one of the unowned orders carrying their email
     * (see scopeForCustomer).
     */
    public function belongsToCustomer(User $user): bool
    {
        return $this->user_id === $user->id
            || ($this->user_id === null && $user->hasVerifiedEmail() && strcasecmp((string) $this->customer_email, (string) $user->email) === 0);
    }

    /**
     * False once this order has reached (or passed) the admin-configured
     * cutoff status — e.g. cutoff = 'shipped' blocks cancelling a shipped or
     * delivered order, but still allows it while pending/processing. See the
     * "Cancellation Rule" settings modal on the Orders admin screen.
     */
    public function canBeCancelled(): bool
    {
        if ($this->status === 'cancelled') {
            return false;
        }

        $currentIndex = array_search($this->status, self::FULFILLMENT_PROGRESSION, true);
        $cutoffIndex = array_search(Setting::orderCancellationCutoffStatus(), self::FULFILLMENT_PROGRESSION, true);

        if ($currentIndex === false || $cutoffIndex === false) {
            return true;
        }

        return $currentIndex < $cutoffIndex;
    }
}
