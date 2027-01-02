<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPES = [
        'purchase' => 'Stock in (purchase)',
        'adjustment' => 'Adjustment',
        'damage' => 'Damaged / lost',
        'sale' => 'Sale',
        'return' => 'Customer return',
        'initial' => 'Opening stock',
    ];

    protected $fillable = ['product_id', 'variation', 'user_id', 'order_id', 'type', 'change', 'balance', 'unit_cost', 'supplier', 'note'];

    protected function casts(): array
    {
        return ['change' => 'integer', 'balance' => 'integer', 'unit_cost' => 'decimal:4'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
