<?php

namespace App\Models;

use App\Concerns\HasCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Validation\ValidationException;

class Coupon extends Model
{
    use HasCreator, HasFactory;

    public const TYPES = ['percentage', 'fixed'];

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_order_amount',
        'max_uses',
        'max_uses_per_user',
        'used_count',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_uses' => 'integer',
            'max_uses_per_user' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Coupon $coupon) {
            if ($coupon->code) {
                $coupon->code = strtoupper($coupon->code);
            }
        });
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * A coupon with no linked products applies site-wide (the historical/default
     * behavior); linking products at all switches it to an allow-list.
     */
    public function isRestrictedToProducts(): bool
    {
        return $this->relationLoaded('products')
            ? $this->products->isNotEmpty()
            : $this->products()->exists();
    }

    public function appliesToProduct(int $productId): bool
    {
        return ! $this->isRestrictedToProducts()
            || ($this->relationLoaded('products')
                ? $this->products->contains('id', $productId)
                : $this->products()->whereKey($productId)->exists());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->max_uses !== null && $this->used_count >= $this->max_uses;
    }

    /** Whether this customer (account or email) has already used the coupon as often as allowed. */
    public function exhaustedForCustomer(?string $email, ?int $userId = null): bool
    {
        // Every POS walk-in carries the same placeholder address: nobody to count by.
        if (str_ends_with((string) $email, '.invalid')) {
            $email = null;
        }

        if ($this->max_uses_per_user === null || ($email === null && $userId === null)) {
            return false;
        }

        $used = Order::query()
            ->where('coupon_code', $this->code)
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($email, $userId) {
                if ($userId !== null) {
                    $q->orWhere('user_id', $userId);
                }
                if ($email !== null && $email !== '') {
                    $q->orWhere('customer_email', $email);
                }
            })
            ->count();

        return $used >= $this->max_uses_per_user;
    }

    /**
     * Counts one use, inside the order's transaction. The row is locked and the
     * limits are checked again, so orders sent at the same moment cannot all
     * pass on the count each of them read earlier. Call it before the order row
     * is written, and before any other read in that transaction.
     */
    public static function redeem(string $code, float $orderAmount, ?string $email, ?int $userId): void
    {
        $coupon = static::where('code', $code)->lockForUpdate()->first();

        if (! $coupon || ! $coupon->isValidFor($orderAmount)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'The coupon code is invalid or no longer available.',
            ]);
        }

        if ($coupon->exhaustedForCustomer($email, $userId)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'You have already used this coupon the maximum number of times.',
            ]);
        }

        $coupon->increment('used_count');
    }

    /**
     * Whether this coupon can currently be applied to an order of the given amount.
     */
    public function isValidFor(float $orderAmount): bool
    {
        return $this->status === 'active'
            && ! $this->isExpired()
            && ! $this->isExhausted()
            && $orderAmount >= (float) ($this->min_order_amount ?? 0);
    }

    /**
     * The discount amount for an order of the given amount — never more than the
     * order itself, so a fixed-amount coupon can't produce a negative total.
     */
    public function discountFor(float $orderAmount): float
    {
        $discount = $this->type === 'percentage'
            ? $orderAmount * ((float) $this->value / 100)
            : (float) $this->value;

        return round(min($discount, $orderAmount), 2);
    }
}
