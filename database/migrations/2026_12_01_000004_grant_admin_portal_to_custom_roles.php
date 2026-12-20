<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::where('name', 'access admin panel')
            ->where('guard_name', 'web')
            ->first();

        if (! $permission) {
            return;
        }

        Role::where('guard_name', 'web')
            ->whereNotIn('name', ['admin', 'dealer', 'delivery_boy', 'customer'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permission = Permission::where('name', 'access admin panel')
            ->where('guard_name', 'web')
            ->first();

        if ($permission) {
            Role::where('guard_name', 'web')
                ->whereNotIn('name', ['admin', 'staff', 'dealer', 'delivery_boy', 'customer'])
                ->get()
                ->each(fn (Role $role) => $role->revokePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
