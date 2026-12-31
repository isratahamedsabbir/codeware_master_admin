<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Seed a demo user for each of the two admin tiers: Admin (the 'admin'
     * Spatie role, which has every permission) and Staff (the 'staff' role,
     * content-only — see RolePermissionSeeder). Also seeds a demo Dealer
     * Portal account — the 'dealer' role alone doesn't grant portal access,
     * it also needs an assigned dealer, which DealerSeeder handles (see
     * access-dealer-portal gate).
     */
    public function run(): void
    {
        // The well-known demo password is for development only. In production the
        // accounts get a random one, printed once (the installer sets its own).
        // An account that already exists keeps the password it has.
        $password = app()->isProduction() ? Str::password(20) : '12345678';

        if (app()->isProduction() && ! User::where('email', 'admin@admin.com')->exists()) {
            $this->command?->warn("Password for the seeded panel accounts: {$password}");
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin',
                'email' => 'admin@admin.com',
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        $admin->assignRole('admin');

        // RolePermissionSeeder runs before this one (assignRole('admin') above
        // needs the role to already exist), so when those rows were created,
        // no admin-role user existed yet for the created_by fallback in
        // AppServiceProvider::configureCreatorTracking() to find. Backfill
        // them now that the admin does.
        Role::whereNull('created_by')->update(['created_by' => $admin->id]);
        Permission::whereNull('created_by')->update(['created_by' => $admin->id]);

        $developer = User::firstOrCreate(
            ['email' => 'developer@developer.com'],
            [
                'name' => 'Developer',
                'email' => 'developer@developer.com',
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        $developer->assignRole('admin');

        $staff = User::firstOrCreate(
            ['email' => 'staff@admin.com'],
            [
                'name' => 'Staff',
                'email' => 'staff@admin.com',
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        $staff->assignRole('staff');

        $dealer = User::firstOrCreate(
            ['email' => 'dealer@admin.com'],
            [
                'name' => 'Dealer',
                'email' => 'dealer@admin.com',
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        $dealer->assignRole('dealer');
    }
}
