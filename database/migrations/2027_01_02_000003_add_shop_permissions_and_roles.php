<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Orders, POS, refunds, reports, customers, inventory and the rest of the shop
 * get permissions of their own, and the ready-made shop roles arrive switched off.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A new site gets all of this from the seeder.
        if (Role::where('name', 'admin')->where('guard_name', 'web')->doesntExist()) {
            return;
        }

        (new RolePermissionSeeder)->run();

        // Inventory used to open with the product permissions: nobody loses it.
        foreach (['view', 'update'] as $verb) {
            Role::where('guard_name', 'web')
                ->whereNotIn('name', array_keys(RolePermissionSeeder::SHOP_ROLES))
                ->whereHas('permissions', fn ($q) => $q->where('name', "{$verb} products"))
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo(Permission::findOrCreate("{$verb} inventory", 'web')));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // The roles may be in use by now; removing them would lock accounts out.
    }
};
