<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealerDocument extends Model
{
    use HasFactory;

    protected $fillable = ['dealer_id', 'name', 'file'];

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(ProductDealer::class, 'dealer_id');
    }
}
