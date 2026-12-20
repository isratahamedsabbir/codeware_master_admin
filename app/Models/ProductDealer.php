<?php

namespace App\Models;

use App\Concerns\CachesContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductDealer extends Model
{
    use CachesContent, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'logo', 'signature', 'mobile', 'email', 'address', 'status', 'sort_order'];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'dealer_id');
    }

    /**
     * Users who can log into the dealer portal (App\Livewire\Dealer\*) and see
     * this dealer's products/orders — a user can be assigned to more than one
     * dealer, see User::dealers().
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'product_dealer_user', 'dealer_id', 'user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DealerDocument::class, 'dealer_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
