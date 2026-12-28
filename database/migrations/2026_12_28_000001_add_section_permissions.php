<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions for the content sections that had none, so they can be granted one
 * by one. Staff reached these before per-permission checks existed, so it keeps them.
 */
return new class extends Migration
{
    private const NOUNS = ['brands', 'types', 'groups', 'services', 'bookings', 'portfolio', 'careers', 'advertisements', 'product attributes'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = [Permission::findOrCreate('view developer guide', 'web')->name];

        foreach (self::NOUNS as $noun) {
            foreach (['view', 'create', 'update', 'delete'] as $verb) {
                $names[] = Permission::findOrCreate("{$verb} {$noun}", 'web')->name;
            }
        }

        Role::where('guard_name', 'web')->whereIn('name', ['admin', 'staff'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo($names));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'view developer guide')->delete();

        foreach (self::NOUNS as $noun) {
            Permission::whereIn('name', ["view {$noun}", "create {$noun}", "update {$noun}", "delete {$noun}"])->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
