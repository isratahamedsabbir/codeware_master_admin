<?php

namespace App\Support;

use App\Models\User;

/**
 * Per-permission access to the admin panel, on top of the access-admin gate.
 *
 * Deny by default: a non-admin reaches a screen or API endpoint only when it is
 * open to every panel user, or its section is listed here and the user holds the
 * matching "{verb} {noun}" permission. A new admin screen is therefore admin-only
 * until it is added to SECTIONS.
 *
 * Used by the route middleware (EnsureAdminPermission), the Livewire action guard
 * (AdminLivewireGuard) and the sidebar/dashboard, so all of them agree.
 */
class AdminAccess
{
    /** Route section (the part after "admin.") => permission nouns, any of which opens it. */
    public const SECTIONS = [
        'posts' => ['posts'],
        'categories' => ['product categories', 'post categories'],
        'product-categories' => ['product categories'],
        'tags' => ['tags'],
        'pages' => ['pages'],
        'cms' => ['pages'],
        'products' => ['products'],
        'inventory' => ['inventory'],
        'product-attributes' => ['product attributes'],
        'product-dealers' => ['products'],
        'product-brands' => ['brands'],
        'types' => ['types'],
        'groups' => ['groups'],
        'services' => ['services'],
        'bookings' => ['bookings'],
        'portfolio' => ['portfolio'],
        'careers' => ['careers'],
        'career-applications' => ['careers'],
        'advertisements' => ['advertisements'],
        'media-library' => ['media'],
        'media' => ['media'],
        'developer-guide' => ['developer guide'],
        'orders' => ['orders'],
        'reports' => ['reports'],
        'coupons' => ['coupons'],
        'shipping-methods' => ['shipping methods'],
        'discounts' => ['discounts'],
        'flash-deals' => ['flash deals'],
        'vouchers' => ['vouchers'],
        'voucher-purchases' => ['vouchers'],
        'contacts' => ['contacts'],
        'comments' => ['comments'],
        'reviews' => ['reviews'],
        'subscribers' => ['subscribers'],
        // The Users screen, cut down to customer accounts (see Users\Index and Show).
        'users' => ['customers'],
    ];

    /** Screens that differ from the rest of their section. An empty list = admin only. */
    public const SCREENS = [
        'orders.pos' => ['pos'],
        'orders.receipt' => ['orders', 'pos'],
        'users.create' => [],
        'users.edit' => [],
        'users.store' => [],
        'users.update' => [],
        'users.destroy' => [],
        'users.password' => [],
        'users.card' => [],
    ];

    /** Enforced by a check in the code rather than by opening a screen. */
    private const IN_CODE = ['file manager', 'cost prices'];

    /** Sections every panel user may open. The file manager has its own gate. */
    private const OPEN = ['dashboard', 'profile', 'about', 'chat', 'mfa', 'file-manager', 'data-transfers'];

    public const VERBS = ['view', 'create', 'update', 'delete'];

    /**
     * Every noun whose permissions do something. A permission outside this list
     * belongs to an admin-only screen and ticking it changes nothing.
     *
     * @return list<string>
     */
    public static function enforcedNouns(): array
    {
        return array_values(array_unique([
            ...array_merge(...array_values(self::SECTIONS)),
            ...array_merge(...array_values(self::SCREENS)),
            ...self::IN_CODE,
        ]));
    }

    /** What things cost the shop: products, inventory, CSV files. */
    public static function seesCosts(?User $user = null): bool
    {
        return self::allows($user ?? auth()->user(), ['cost prices'], 'view');
    }

    public static function changesStock(?User $user = null): bool
    {
        return self::allows($user ?? auth()->user(), ['inventory'], 'update');
    }

    /** Giving money back: a POS return, or marking an order refunded. */
    public static function refunds(?User $user = null): bool
    {
        return self::allows($user ?? auth()->user(), ['orders'], 'refund');
    }

    /**
     * Whether the user holds "{verb} {noun}" for any of the nouns. Admins always do.
     *
     * @param  array<int, string>  $nouns
     * @param  array<int, string>|string  $verbs  any one is enough
     */
    public static function allows(?User $user, array $nouns, array|string $verbs): bool
    {
        if (! $user || $user->hasInactiveRole()) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        foreach ($nouns as $noun) {
            foreach ((array) $verbs as $verb) {
                if ($user->checkPermissionTo(self::permission($verb, $noun))) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Whether the user may open the route with this name (admin.* or api.v1.admin.*). */
    public static function allowsRoute(?User $user, ?string $routeName): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        $parts = explode('.', (string) preg_replace('/^(api\.v1\.)?admin\./', '', (string) $routeName));
        $section = $parts[0];

        if (in_array($section, self::OPEN, true)) {
            return true;
        }

        // The upload endpoint behind the media picker: MediaLibraryPolicy decides.
        if (implode('.', $parts) === 'media-library.chunk-upload') {
            return true;
        }

        $nouns = self::nounsFor($parts);

        if ($nouns === null) {
            return false;
        }

        $verb = match (end($parts)) {
            'create', 'store' => 'create',
            'edit', 'update', 'restore' => 'update',
            'destroy' => 'delete',
            default => 'view',
        };

        return self::allows($user, $nouns, $verb);
    }

    /**
     * The closest entry wins: orders.pos.shift is POS, orders.show is Orders.
     *
     * @param  list<string>  $parts  the route name without its "admin." prefix
     * @return list<string>|null
     */
    private static function nounsFor(array $parts): ?array
    {
        for ($length = count($parts); $length > 1; $length--) {
            $screen = implode('.', array_slice($parts, 0, $length));

            if (isset(self::SCREENS[$screen])) {
                return self::SCREENS[$screen];
            }
        }

        return self::SECTIONS[$parts[0]] ?? null;
    }

    /** Media has no "create"/"update" permissions — both are "upload media"; the till is one "use pos". */
    private static function permission(string $verb, string $noun): string
    {
        if ($noun === 'pos') {
            return 'use pos';
        }

        if ($noun === 'media' && in_array($verb, ['create', 'update'], true)) {
            $verb = 'upload';
        }

        return "{$verb} {$noun}";
    }
}
