<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'is_enabled', 'mode', 'credentials', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'credentials' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    /**
     * A gateway with a mode keeps one credential set per mode
     * (`credentials.sandbox.*`, `credentials.live.*`), so switching the mode
     * switches the keys without retyping them. Gateways without a mode (manual,
     * Apple Pay, Google Pay) stay flat.
     */
    public function credential(string $key, mixed $default = null): mixed
    {
        return $this->credentialsForForm()[$this->mode ?? ''][$key]
            ?? $this->credentials[$key]
            ?? $default;
    }

    /**
     * Credentials saved before they were split by mode are flat; they belong to
     * whichever mode the gateway is in.
     *
     * @return array<string, mixed>
     */
    public function credentialsForForm(): array
    {
        $credentials = $this->credentials ?? [];

        if ($this->mode === null || $credentials === [] || array_filter($credentials, 'is_array') !== []) {
            return $credentials;
        }

        return [$this->mode => $credentials];
    }
}
