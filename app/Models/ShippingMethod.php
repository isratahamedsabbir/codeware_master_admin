<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ShippingMethod extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'cost', 'status', 'is_default'];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // An inactive method is never offered at checkout, so it cannot stay
        // the pre-selected one.
        static::saving(function (ShippingMethod $method) {
            if ($method->status !== 'active') {
                $method->is_default = false;
            }
        });
    }

    /**
     * Makes this the only method pre-selected at checkout, switching it on
     * if it was off.
     */
    public function makeDefault(): void
    {
        DB::transaction(function () {
            static::query()->whereKeyNot($this->getKey())->update(['is_default' => false]);

            $this->update(['is_default' => true, 'status' => 'active']);
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
