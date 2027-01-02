<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions and the built-in roles. Safe to run again on a live site: it adds
 * what is missing and never touches a role that is already set up — not its
 * permissions, not whether it is switched on, not its 2FA.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Ready-made roles for the people who run a shop. They arrive switched off;
     * an admin reviews one and switches it on in Admin → Roles.
     *
     * @var array<string, list<string>>
     */
    public const SHOP_ROLES = [
        // Runs the shop day to day. No accounts, roles or site settings.
        'manager' => [
            'access admin panel', 'view dashboard',
            'view products', 'create products', 'update products', 'delete products',
            'view product categories', 'create product categories', 'update product categories', 'delete product categories',
            'view product attributes', 'create product attributes', 'update product attributes', 'delete product attributes',
            'view brands', 'create brands', 'update brands', 'delete brands',
            'view tags', 'create tags', 'update tags', 'delete tags',
            'view media', 'upload media', 'delete media',
            'view inventory', 'update inventory', 'view cost prices',
            'view orders', 'create orders', 'update orders', 'refund orders', 'use pos',
            'view reports', 'view customers',
            'view coupons', 'create coupons', 'update coupons', 'delete coupons',
            'view discounts', 'create discounts', 'update discounts', 'delete discounts',
            'view flash deals', 'create flash deals', 'update flash deals', 'delete flash deals',
            'view vouchers', 'create vouchers', 'update vouchers', 'delete vouchers',
            'view shipping methods', 'create shipping methods', 'update shipping methods', 'delete shipping methods',
            'view contacts', 'update contacts', 'delete contacts',
            'view comments', 'update comments', 'delete comments',
            'view reviews', 'update reviews', 'delete reviews',
            'view subscribers',
        ],
        // The till only: no refunds, no other orders, no cost prices.
        'cashier' => ['access admin panel', 'view dashboard', 'use pos'],
        'order-staff' => [
            'access admin panel', 'view dashboard',
            'view orders', 'create orders', 'update orders', 'view customers', 'view products', 'view inventory',
        ],
        'inventory-staff' => [
            'access admin panel', 'view dashboard',
            'view inventory', 'update inventory', 'view cost prices', 'view products',
        ],
        // Reads the numbers, changes nothing.
        'accountant' => [
            'access admin panel', 'view dashboard',
            'view orders', 'view reports', 'view customers', 'view inventory', 'view cost prices', 'view coupons', 'view vouchers',
        ],
    ];

    /**
     * Seed roles and permissions.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'access admin panel', 'access dealer portal', 'access delivery portal',
            'view dashboard',
            'view posts', 'create posts', 'update posts', 'delete posts',
            'view post categories', 'create post categories', 'update post categories', 'delete post categories',
            'view tags', 'create tags', 'update tags', 'delete tags',
            'view pages', 'create pages', 'update pages', 'delete pages',
            'view products', 'create products', 'update products', 'delete products',
            'view product categories', 'create product categories', 'update product categories', 'delete product categories',
            'view media', 'upload media', 'delete media',
            'view settings', 'update settings',
            'view contacts', 'update contacts', 'delete contacts',
            'view comments', 'update comments', 'delete comments',
            'view subscribers', 'delete subscribers',
            'view reviews', 'update reviews', 'delete reviews',
            'view roles', 'manage roles',
            'view users', 'create users', 'update users', 'delete users',
            'view file manager', 'manage file manager',
            'view brands', 'create brands', 'update brands', 'delete brands',
            'view types', 'create types', 'update types', 'delete types',
            'view groups', 'create groups', 'update groups', 'delete groups',
            'view services', 'create services', 'update services', 'delete services',
            'view bookings', 'create bookings', 'update bookings', 'delete bookings',
            'view portfolio', 'create portfolio', 'update portfolio', 'delete portfolio',
            'view careers', 'create careers', 'update careers', 'delete careers',
            'view advertisements', 'create advertisements', 'update advertisements', 'delete advertisements',
            'view product attributes', 'create product attributes', 'update product attributes', 'delete product attributes',
            'view developer guide',
            'view inventory', 'update inventory', 'view cost prices',
            'view orders', 'create orders', 'update orders', 'refund orders', 'use pos',
            'view reports', 'view customers',
            'view coupons', 'create coupons', 'update coupons', 'delete coupons',
            'view discounts', 'create discounts', 'update discounts', 'delete discounts',
            'view flash deals', 'create flash deals', 'update flash deals', 'delete flash deals',
            'view vouchers', 'create vouchers', 'update vouchers', 'delete vouchers',
            'view shipping methods', 'create shipping methods', 'update shipping methods', 'delete shipping methods',
        ];

        $added = collect($permissions)
            ->map(fn (string $name) => Permission::findOrCreate($name, 'web'))
            ->filter(fn (Permission $permission) => $permission->wasRecentlyCreated);

        $admin = Role::findOrCreate('admin', 'web');

        // admin has everything, except what an owner took away from it on purpose
        // (the File Manager): a later run only hands over permissions that are new.
        if ($this->isNew($admin)) {
            $admin->syncPermissions(Permission::all());
            // 2FA is on for the admin role by default (it is also forced by
            // security.require_admin_mfa); every other role opts in from Admin → Roles.
            $admin->update(['status' => 'active', 'mfa_enabled' => true]);
        } elseif ($added->isNotEmpty()) {
            $admin->givePermissionTo($added);
        }

        // Staff: content-only. No access to Settings, Users, Roles/Permissions, Menu,
        // Activity History, Localization, Contacts, Comments, or the File Manager —
        // those stay Admin/Super Admin only (see access-admin-system gate in
        // AppServiceProvider). Ships switched off like the storefront-facing tiers:
        // an admin enables it deliberately from Admin → Roles.
        $this->createInactiveRole('staff', [
            'access admin panel',
            'view dashboard',
            'view posts', 'create posts', 'update posts', 'delete posts',
            'view post categories', 'create post categories', 'update post categories', 'delete post categories',
            'view tags', 'create tags', 'update tags', 'delete tags',
            'view pages', 'create pages', 'update pages', 'delete pages',
            'view products', 'create products', 'update products', 'delete products',
            'view product categories', 'create product categories', 'update product categories', 'delete product categories',
            'view media', 'upload media', 'delete media',
            'view brands', 'create brands', 'update brands', 'delete brands',
            'view types', 'create types', 'update types', 'delete types',
            'view groups', 'create groups', 'update groups', 'delete groups',
            'view services', 'create services', 'update services', 'delete services',
            'view bookings', 'create bookings', 'update bookings', 'delete bookings',
            'view portfolio', 'create portfolio', 'update portfolio', 'delete portfolio',
            'view careers', 'create careers', 'update careers', 'delete careers',
            'view advertisements', 'create advertisements', 'update advertisements', 'delete advertisements',
            'view product attributes', 'create product attributes', 'update product attributes', 'delete product attributes',
            'view developer guide',
            'view inventory', 'update inventory',
        ]);

        foreach (self::SHOP_ROLES as $name => $rolePermissions) {
            $this->createInactiveRole($name, $rolePermissions);
        }

        // Dealer: no admin-panel permissions at all — this role only gates entry to
        // the separate Dealer Portal (see access-dealer-portal in AppServiceProvider),
        // it grants nothing under /admin/*.
        $this->createInactiveRole('dealer');

        // Delivery boy: same idea as Dealer — no admin-panel permissions, only
        // gates entry to the separate Delivery Portal (see access-delivery-portal
        // in AppServiceProvider). Never combined with admin/staff/dealer.
        $this->createInactiveRole('delivery_boy');

        // Customer: the default tier for everyone who registers through the public
        // site/API (see CreateNewUser) — no admin-panel permissions, access-admin
        // already excludes it. Every user belongs to some role; this is the
        // catch-all for the ones that aren't admin/staff/dealer.
        $this->createInactiveRole('customer');
    }

    /** Never set up: just created, or created bare (a factory, a registration) before this ran. */
    private function isNew(Role $role): bool
    {
        return $role->wasRecentlyCreated || $role->permissions()->doesntExist();
    }

    /**
     * Creates one of the non-admin roles switched off, so a fresh install ships
     * with only the admin tier live: an admin enables each one deliberately from
     * Admin → Roles, the same "inactive until switched on" rule every other
     * create-form in the panel follows. An existing role is left as it is.
     *
     * @param  list<string>  $permissions
     */
    private function createInactiveRole(string $name, array $permissions = []): void
    {
        $role = Role::findOrCreate($name, 'web');

        if ($role->wasRecentlyCreated) {
            $role->update(['status' => 'inactive']);
            $role->syncPermissions($permissions);
        }
    }
}
