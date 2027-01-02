<?php

namespace App\Support;

use App\Jobs\PushToCrm;
use App\Models\CrmSync;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * The connection to an external CRM (Admin → CRM): its settings, and the one way
 * a record is put in line to be sent.
 *
 *   site → CRM   model change → queue() → crm_syncs → PushToCrm → signed POST
 *   CRM → site   /api/v1/crm/* → CrmInbound
 *
 * Each resource has its own direction. Nothing here depends on a particular CRM:
 * anything that can take a webhook and call a REST API fits, directly or through
 * a middleman such as Zapier, Make or n8n.
 */
class Crm
{
    /** resource => model */
    public const RESOURCES = [
        'customer' => User::class,
        'product' => Product::class,
        'order' => Order::class,
    ];

    public const DIRECTIONS = [
        'off' => 'Off',
        'push' => 'Site → CRM',
        'pull' => 'CRM → Site',
        'both' => 'Both ways',
    ];

    public static function enabled(): bool
    {
        return (bool) Setting::get('crm_enabled') && Features::enabled('crm');
    }

    public static function direction(string $resource): string
    {
        $direction = (string) Setting::get("crm_{$resource}_direction", 'off');

        return isset(self::DIRECTIONS[$direction]) ? $direction : 'off';
    }

    public static function url(): string
    {
        return (string) Setting::get('crm_webhook_url');
    }

    /** Whether our records of this kind may be given to the CRM. */
    public static function shares(string $resource): bool
    {
        return self::enabled() && in_array(self::direction($resource), ['push', 'both'], true);
    }

    /** Whether the CRM may create and change our records of this kind. */
    public static function accepts(string $resource): bool
    {
        return self::enabled() && in_array(self::direction($resource), ['pull', 'both'], true);
    }

    public static function pushes(string $resource): bool
    {
        return self::shares($resource) && self::url() !== '';
    }

    /** Never public: a new settings row is readable at /settings/public unless told otherwise. */
    public static function set(string $key, mixed $value): void
    {
        Setting::firstOrCreate(['key' => $key], ['group' => 'crm', 'is_public' => false]);
        Setting::set($key, $value);
    }

    /** A new signing secret, returned once; stored encrypted because we sign with it. */
    public static function rotateSecret(): string
    {
        $secret = 'whsec_'.Str::random(40);
        self::set('crm_webhook_secret', Crypt::encryptString($secret));

        return $secret;
    }

    public static function secret(): ?string
    {
        return self::decrypted('crm_webhook_secret');
    }

    /** Optional bearer token some CRMs want on every request. */
    public static function accessToken(): ?string
    {
        return self::decrypted('crm_access_token');
    }

    /** A new key for the CRM to call us with, returned once; only its hash is stored. */
    public static function rotateApiKey(): string
    {
        $key = 'crm_'.Str::random(48);
        self::set('crm_api_key_hash', hash('sha256', $key));

        return $key;
    }

    public static function keyMatches(?string $key): bool
    {
        $hash = (string) Setting::get('crm_api_key_hash');

        return $hash !== '' && filled($key) && hash_equals($hash, hash('sha256', $key));
    }

    private static function decrypted(string $key): ?string
    {
        $value = Setting::get($key);

        try {
            return filled($value) ? Crypt::decryptString($value) : null;
        } catch (Throwable) {
            return null; // APP_KEY changed: generate it again on the CRM screen.
        }
    }

    public static function resourceOf(Model $record): ?string
    {
        return array_search($record::class, self::RESOURCES, true) ?: null;
    }

    /**
     * The records of a resource the CRM may see. A customer is an account with no
     * role but "customer": staff, dealers and riders never leave the site.
     */
    public static function query(string $resource): Builder
    {
        return match ($resource) {
            'customer' => User::query()->whereDoesntHave('roles', fn (Builder $q) => $q->where('name', '!=', 'customer')),
            'product' => Product::withTrashed(),
            'order' => Order::withTrashed(),
        };
    }

    /**
     * Put a record in line for the CRM, once whatever transaction it is in
     * commits. Can never fail the change that caused it.
     */
    public static function queue(Model $record): void
    {
        $resource = self::resourceOf($record);

        if ($resource === null || Outbound::muted()) {
            return;
        }

        try {
            if (self::pushes($resource)) {
                $id = (int) $record->getKey();
                DB::afterCommit(fn () => rescue(fn () => self::enqueue($resource, $id)));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function enqueue(string $resource, int $recordId, bool $force = false): void
    {
        // The lock keeps two simultaneous changes from opening two rows.
        $sync = Cache::lock("crm:enqueue:{$resource}:{$recordId}", 10)->block(5, function () use ($resource, $recordId, $force) {
            $sync = CrmSync::firstOrNew([
                'direction' => 'out',
                'resource' => $resource,
                'record_id' => $recordId,
                'status' => 'pending',
            ]);

            $sync->force = $sync->force || $force;
            // The job below sends it; the scheduler steps in if that job is lost.
            $sync->next_attempt_at = now()->addMinutes(5);
            $sync->save();

            return $sync;
        });

        // A short pause lets a form finish saving what hangs off the record.
        PushToCrm::dispatch($sync->id)->delay(5);
    }
}
