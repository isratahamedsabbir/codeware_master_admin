<?php

namespace Database\Seeders;

use App\Models\ProductDealer;
use App\Models\User;
use Illuminate\Database\Seeder;

class DealerSeeder extends Seeder
{
    /**
     * Seed a default dealer and assign the demo dealer@admin.com account to it.
     * The 'dealer' role alone doesn't pass the access-dealer-portal gate — a
     * user also needs an assigned dealer (see User::dealers(), AdminSeeder).
     */
    public function run(): void
    {
        $dealer = ProductDealer::firstOrCreate(
            ['name' => 'Default Dealer'],
            [
                'email' => 'dealer@admin.com',
                'mobile' => '01700000000',
                'address' => 'Dhaka, Bangladesh',
                'status' => 'active',
            ],
        );

        $user = User::where('email', 'dealer@admin.com')->first();

        if ($user) {
            $dealer->users()->syncWithoutDetaching([$user->id]);
        }
    }
}
