<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The domain each panel is served on (see App\Support\Domains). The first rows
 * take over what .env said, so an existing install keeps its addresses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('key', 20)->unique();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        foreach (['admin' => 'ADMIN_URL', 'dealer' => 'DEALER_URL', 'delivery' => 'DELIVERY_URL', 'api' => 'API_URL'] as $key => $variable) {
            DB::table('domains')->insert([
                'key' => $key,
                'url' => env($variable) ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Sidebar link for an install that already has its menu; a fresh one gets
        // it from AdminMenuSeeder.
        $group = DB::table('menu_items')->where('group', 'admin-sidebar')->where('route_name', 'admin.settings')->first();

        if ($group) {
            DB::table('menu_items')->insert([
                'group' => 'admin-sidebar',
                'parent_id' => $group->parent_id,
                'is_group' => false,
                'label' => 'Domains',
                'icon' => 'globe-alt',
                'route_name' => 'admin.domains',
                'sort_order' => $group->sort_order,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Cache::forget('admin-menu:items');
        }
    }

    public function down(): void
    {
        DB::table('menu_items')->where('route_name', 'admin.domains')->delete();
        Schema::dropIfExists('domains');
    }
};
