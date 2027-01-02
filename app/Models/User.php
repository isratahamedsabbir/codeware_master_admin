<?php

namespace App\Models;

use App\Concerns\HasUniqueCode;
use App\Notifications\QueuedVerifyEmail;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'code', 'password', 'photo', 'signature', 'provider', 'provider_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUniqueCode, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** The role that opens the Delivery Portal (see 'access-delivery-portal'). */
    public const DELIVERY_ROLE = 'delivery_boy';

    /**
     * Roles that can never be combined with DELIVERY_ROLE — only a customer
     * account can be a delivery rider (see Users\Form and the gate).
     */
    public const DELIVERY_INELIGIBLE_ROLES = ['admin', 'staff', 'dealer'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_otp_enabled_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'balance' => 'decimal:2',
            'points' => 'integer',
        ];
    }

    /**
     * The auto-generated USR-XXXXXXXX business code (see HasUniqueCode).
     */
    protected function uniqueCodePrefix(): string
    {
        return 'USR';
    }

    /**
     * Normalizes case on every write (registration, admin creation, social
     * login, profile updates) so "User@Example.com" and "user@example.com"
     * can't end up as two different accounts.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value !== null ? Str::lower($value) : $value,
        );
    }

    /**
     * Query the 1-on-1 chat conversations this user is a participant of, on either
     * side of the pair. Not a formal Eloquent relation since a conversation's other
     * participant can be in either the user_one_id or user_two_id column.
     */
    protected static function booted(): void
    {
        foreach (['saved', 'deleted'] as $event) {
            Role::{$event}(fn () => self::flushRoleStatuses());
        }

        // A changed password (reset, profile, admin edit) signs out every API
        // token — a stolen token must not outlive the credential it came from.
        static::updated(function (User $user) {
            if ($user->wasChanged('password')) {
                $user->tokens()->delete();
            }

            // Guest orders placed with an address nobody had proven yet were left
            // unowned (OrderPlacement::resolveGuestBuyer()); now they have an owner.
            if ($user->wasChanged('email_verified_at') && $user->hasVerifiedEmail()) {
                Order::whereNull('user_id')
                    ->where('customer_email', $user->email)
                    ->update(['user_id' => $user->id]);
            }
        });
    }

    public function conversations(): Builder
    {
        return Conversation::forUser($this);
    }

    /**
     * Dealer(s) this user can access the dealer portal for (App\Livewire\Dealer\*)
     * — see 'access-dealer-portal' gate. A user can be assigned to more than one
     * dealer, in which case the portal shows products/orders across all of them.
     */
    public function dealers(): BelongsToMany
    {
        return $this->belongsToMany(ProductDealer::class, 'product_dealer_user', 'user_id', 'dealer_id');
    }

    /**
     * Orders assigned to this user as their delivery rider (see Order::deliveryBoy()).
     */
    public function assignedDeliveries(): HasMany
    {
        return $this->hasMany(Order::class, 'delivery_boy_id');
    }

    /**
     * True when this account holds the delivery_boy role and no
     * admin/staff/dealer role — the role alone isn't enough, so a rider who
     * also picks up one of those roles loses delivery access right away.
     */
    public function isDeliveryBoy(): bool
    {
        return ($this->hasRole(self::DELIVERY_ROLE) || $this->checkPermissionTo('access delivery portal'))
            && ! $this->hasAnyRole(self::DELIVERY_INELIGIBLE_ROLES);
    }

    /**
     * Shoppers only: no role, or none but "customer". Staff, dealer and rider
     * accounts are never in here.
     */
    public function scopeCustomers(Builder $query): void
    {
        $query->whereDoesntHave('roles', fn (Builder $q) => $q->where('name', '!=', 'customer'));
    }

    /** The dealer role always opens the Dealer Portal; other roles when ticked on the role form. */
    public function mayUseDealerPortal(): bool
    {
        return $this->hasRole('dealer') || $this->checkPermissionTo('access dealer portal');
    }

    /**
     * Names of the roles that open the dealer or delivery portal: the built-in
     * one, plus any role given the portal's permission.
     *
     * @return array<int, string>
     */
    public static function portalRoleNames(string $portal): array
    {
        $builtIn = $portal === 'delivery' ? self::DELIVERY_ROLE : 'dealer';

        $names = Role::where('guard_name', 'web')
            ->whereHas('permissions', fn (Builder $q) => $q->where('name', "access {$portal} portal"))
            ->pluck('name')
            ->push($builtIn)
            ->unique();

        // admin holds every permission, which must not make it a dealer or rider role.
        $names = $names->diff($portal === 'delivery' ? self::DELIVERY_INELIGIBLE_ROLES : ['admin']);

        return $names->values()->all();
    }

    /**
     * Riders an admin can assign an order to — see isDeliveryBoy(), plus
     * blocked accounts and deactivated roles left out since they can't log
     * in to deliver.
     */
    public function scopeDeliveryBoys(Builder $query): Builder
    {
        return $query->where('is_blocked', false)
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('name', self::portalRoleNames('delivery')))
            ->whereDoesntHave('roles', fn (Builder $q) => $q->where(fn (Builder $q2) => $q2
                ->whereIn('name', self::DELIVERY_INELIGIBLE_ROLES)
                ->orWhere('status', 'inactive')));
    }

    public function documents(): HasMany
    {
        return $this->hasMany(UserDocument::class);
    }

    /**
     * Favorite products this user saved (see App\Support\Favorites).
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    /**
     * FCM device tokens this user has registered (see FirebaseTokenController
     * — POST/DELETE /api/v1/firebase/tokens) — App\Support\Firebase::sendToUser()
     * pushes to every one of them.
     */
    public function firebaseTokens(): HasMany
    {
        return $this->hasMany(FirebaseToken::class);
    }

    /**
     * True when this user holds at least one role (Admin → Roles) that's
     * been switched to inactive — used to lock the account out of both
     * logins (FortifyServiceProvider, Dealer\Auth\Login) and the
     * access-admin/access-dealer-portal gates the moment a role is
     * deactivated, without waiting for them to log out on their own.
     */
    public function hasInactiveRole(): bool
    {
        // Read off the (eagerly loaded once) roles relation and the per-request
        // role-status map instead of an EXISTS query: access-admin is a Gate
        // that the sidebar evaluates for every menu item.
        $statuses = self::roleStatuses();

        return $this->roles->contains(fn ($role) => ($statuses[$role->name] ?? $role->status) === 'inactive');
    }

    /**
     * Whether the named role (Admin → Roles) is currently switched on, for the
     * admin surfaces that hang off a single role — the Access Control → Dealers
     * link and the product form's dealer picker both disappear with the 'dealer'
     * role, since neither means anything while the Dealer Portal is off.
     *
     * A role that doesn't exist at all counts as off: Admin → Roles can delete
     * any role but 'admin', and a deleted 'dealer' leaves the same dead ends
     * behind that a deactivated one does.
     */
    public static function isRoleActive(string $role): bool
    {
        return (self::roleStatuses()[$role] ?? null) === 'active';
    }

    /**
     * name => status of every role, read once per request. The admin sidebar
     * asks isRoleActive()/hasInactiveRole() for every menu item, which used to
     * be one query each. Keyed by the current request object so it dies with the request
     * (and per test app), and flushed whenever a role is saved or deleted.
     *
     * @var array<int, array<string, string>>
     */
    private static array $roleStatuses = [];

    /** @return array<string, string> */
    private static function roleStatuses(): array
    {
        $key = spl_object_id(request());

        return self::$roleStatuses[$key] ??= Role::query()->pluck('status', 'name')->all();
    }

    public static function flushRoleStatuses(): void
    {
        self::$roleStatuses = [];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /**
     * Get the user's profile photo URL
     */
    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        return Storage::disk('public')->url($this->photo);
    }

    /**
     * Get the user's signature image URL
     */
    public function getSignatureUrlAttribute(): ?string
    {
        if (! $this->signature) {
            return null;
        }

        return Storage::disk('public')->url($this->signature);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }
}
