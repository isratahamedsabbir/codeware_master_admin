<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * "Login URL" on the role form: lets any role be opened the dealer or delivery
 * portal, the way "access admin panel" already does for the admin panel.
 */
return new class extends Migration
{
    private const PORTALS = ['dealer' => 'access dealer portal', 'delivery_boy' => 'access delivery portal'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PORTALS as $roleName => $name) {
            $permission = Permission::findOrCreate($name, 'web');

            Role::where('guard_name', 'web')->whereIn('name', ['admin', $roleName])->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_values(self::PORTALS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
