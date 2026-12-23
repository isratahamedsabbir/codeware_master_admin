<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Feature extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'label', 'is_enabled'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::flushEnabledMap());
        static::deleted(fn () => self::flushEnabledMap());
    }

    /**
     * key => is_enabled.
     *
     * Cached as a plain array (not an Eloquent collection) and rebuilt into a
     * Collection on every read — busted on any save/delete via the booted()
     * hooks above. See Language::activeCached() for why: caching a
     * Collection/model object directly through the database cache driver is
     * unreliable cross-process and intermittently unserializes as a broken
     * `__PHP_Incomplete_Class`.
     *
     * @return Collection<string, bool>
     */
    public static function enabledMapCached(): Collection
    {
        // Memoised for the request: Features::enabled() is called for every
        // sidebar item and parent feature, and with the database cache store
        // each Cache::rememberForever() is its own SELECT (58 per admin page).
        $key = spl_object_id(request());

        return collect(self::$mapMemo[$key] ??= Cache::rememberForever(
            'features:enabled-map',
            fn () => static::query()->get(['key', 'is_enabled'])->toArray(),
        ))->pluck('is_enabled', 'key');
    }

    /** @var array<int, array<int, array<string, mixed>>> */
    private static array $mapMemo = [];

    public static function flushEnabledMap(): void
    {
        self::$mapMemo = [];
        Cache::forget('features:enabled-map');
    }
}
