<?php

namespace App\Support;

use App\Models\Advertisement;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Which advertisement sits in which banner slot of the home page.
 *
 * Banners are laid out two to a row (slot 0 and 1 are the first row, 2 and 3 the
 * second…). Until the owner picks one on the page (Site Editor → click a banner),
 * the running ads simply fill the slots in order. The first pick freezes that
 * order into the `home_ad_slots` setting — {"0": adId, "3": adId} — so changing
 * one slot never reshuffles the others; from then on a slot is exactly what is
 * stored, and an empty slot shows nothing to visitors.
 */
class HomeAdSlots
{
    public const KEY = 'home_ad_slots';

    public const MAX_SLOTS = 40;

    /** The product page's sponsored banner: one slot of its own (`product_ad`: an ad id, "none", or unset = the first running ad). */
    public const PRODUCT_SLOT = 100;

    public const PRODUCT_KEY = 'product_ad';

    /** @var array<int, Advertisement>|null */
    private static ?array $resolved = null;

    /** Running ads, oldest first (empty when the Advertisements feature is off). */
    public static function running(): Collection
    {
        return Features::enabled('advertisements') ? Advertisement::active()->orderBy('id')->get() : collect();
    }

    /** The owner's saved picks (slot => ad id), or null while the slots are still automatic. */
    public static function manual(): ?array
    {
        $raw = Setting::get(self::KEY);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

        return is_array($decoded) ? array_map('intval', array_filter($decoded, 'is_numeric')) : null;
    }

    /** @return array<int, Advertisement> slot => ad, filled slots only */
    public static function filled(): array
    {
        if (self::$resolved !== null) {
            return self::$resolved;
        }

        $running = self::running();
        $manual = self::manual();

        if ($manual === null) {
            return self::$resolved = $running->values()->take(self::MAX_SLOTS)->all();
        }

        $byId = $running->keyBy('id');
        $slots = [];

        foreach ($manual as $slot => $id) {
            if (isset($byId[$id]) && (int) $slot >= 0 && (int) $slot < self::MAX_SLOTS) {
                $slots[(int) $slot] = $byId[$id];
            }
        }

        ksort($slots);

        return self::$resolved = $slots;
    }

    /** The ad on the product page: the owner's pick, else the first running ad. */
    public static function productAd(): ?Advertisement
    {
        $running = self::running();
        $raw = (string) Setting::get(self::PRODUCT_KEY, '');

        if ($raw === '') {
            return $running->first();
        }

        return $raw === 'none' ? null : $running->firstWhere('id', (int) $raw);
    }

    public static function get(int $slot): ?Advertisement
    {
        return self::filled()[$slot] ?? null;
    }

    /** Number of banner rows that hold at least one ad. */
    public static function rows(): int
    {
        $filled = self::filled();

        return $filled === [] ? 0 : intdiv(max(array_keys($filled)), 2) + 1;
    }

    /** Put an ad (or, with null, nothing) in a slot. False when the slot or ad is not valid. */
    public static function save(int $slot, ?int $adId): bool
    {
        if ($slot === self::PRODUCT_SLOT) {
            if ($adId !== null && ! self::running()->contains('id', $adId)) {
                return false;
            }

            Setting::set(self::PRODUCT_KEY, $adId === null ? 'none' : (string) $adId);

            return true;
        }

        if ($slot < 0 || $slot >= self::MAX_SLOTS) {
            return false;
        }

        if ($adId !== null && ! self::running()->contains('id', $adId)) {
            return false;
        }

        // The first pick freezes what the visitor sees now, so only this slot moves.
        $map = self::manual() ?? array_map(fn (Advertisement $ad) => $ad->id, self::filled());

        if ($adId === null) {
            unset($map[$slot]);
        } else {
            $map[$slot] = $adId;
        }

        Setting::set(self::KEY, json_encode((object) $map));
        self::$resolved = null;

        return true;
    }

    /** Every ad the admin has added, for the picker: running ones can be chosen. */
    public static function choices(): array
    {
        return Advertisement::query()->orderBy('id')->get()->map(fn (Advertisement $ad) => [
            'id' => $ad->id,
            'name' => (string) $ad->name,
            'image' => (string) $ad->image,
            'running' => $ad->isActive(),
        ])->all();
    }

    public static function forget(): void
    {
        self::$resolved = null;
    }
}
