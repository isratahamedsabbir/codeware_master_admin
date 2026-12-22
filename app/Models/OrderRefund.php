<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderRefund extends Model
{
    protected $fillable = ['order_id', 'user_id', 'amount', 'method', 'reason', 'items', 'restocked'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'items' => 'array', 'restocked' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
