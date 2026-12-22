<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosHeldSale extends Model
{
    protected $fillable = ['user_id', 'label', 'cart', 'details'];

    protected function casts(): array
    {
        return ['cart' => 'array', 'details' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
