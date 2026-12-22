<?php

namespace App\Models;

use App\Support\PaymentMethods;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * One cashier's till session. Sales belong to a shift by cashier + time window
 * (opened_at … closed_at), so nothing on the order itself has to point back here.
 */
class PosShift extends Model
{
    protected $fillable = [
        'user_id', 'opening_cash', 'expected_cash', 'closing_cash', 'difference', 'note', 'opened_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'closing_cash' => 'decimal:2',
            'difference' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function openFor(int $userId): ?self
    {
        return static::where('user_id', $userId)->whereNull('closed_at')->latest('id')->first();
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** @return Collection<int, Order> POS sales this cashier rang up while the shift was open. */
    public function orders(): Collection
    {
        return Order::where('source', 'pos')
            ->where('cashier_id', $this->user_id)
            ->where('created_at', '>=', $this->opened_at)
            ->when($this->closed_at, fn ($q) => $q->where('created_at', '<=', $this->closed_at))
            ->get();
    }

    /** @return Collection<int, OrderRefund> */
    public function refunds(): Collection
    {
        return OrderRefund::where('user_id', $this->user_id)
            ->where('created_at', '>=', $this->opened_at)
            ->when($this->closed_at, fn ($q) => $q->where('created_at', '<=', $this->closed_at))
            ->get();
    }

    /**
     * The figures behind the Z-report: sales per payment method (split sales
     * counted by part), refunds, and the cash the till should hold.
     *
     * @return array{sales: float, orders: int, refunds: float, by_method: array<string, float>, cash_sales: float, cash_refunds: float, expected_cash: float}
     */
    public function summary(): array
    {
        $orders = $this->orders();
        $refunds = $this->refunds();
        $byMethod = [];

        foreach ($orders as $order) {
            if ($order->payment_status !== 'paid') {
                continue;
            }
            foreach ($order->paymentParts() as $part) {
                $byMethod[$part['method']] = round(($byMethod[$part['method']] ?? 0) + $part['amount'], 2);
            }
        }

        $cashSales = $byMethod[PaymentMethods::COD] ?? 0.0;
        $cashRefunds = round((float) $refunds->where('method', PaymentMethods::COD)->sum('amount'), 2);

        return [
            'sales' => round(array_sum($byMethod), 2),
            'orders' => $orders->count(),
            'refunds' => round((float) $refunds->sum('amount'), 2),
            'by_method' => $byMethod,
            'cash_sales' => $cashSales,
            'cash_refunds' => $cashRefunds,
            'expected_cash' => round((float) $this->opening_cash + $cashSales - $cashRefunds, 2),
        ];
    }
}
