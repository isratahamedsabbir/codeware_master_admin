<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pairs one of our records with its CRM record. */
class CrmLink extends Model
{
    protected $fillable = ['resource', 'record_id', 'external_id', 'last_hash', 'last_synced_at'];

    protected function casts(): array
    {
        return ['last_synced_at' => 'datetime'];
    }

    public static function for(string $resource, int $recordId): ?self
    {
        return static::where('resource', $resource)->where('record_id', $recordId)->first();
    }

    public static function forExternal(string $resource, string $externalId): ?self
    {
        return static::where('resource', $resource)->where('external_id', $externalId)->first();
    }

    public static function externalId(string $resource, ?int $recordId): ?string
    {
        return $recordId === null ? null : static::for($resource, $recordId)?->external_id;
    }
}
