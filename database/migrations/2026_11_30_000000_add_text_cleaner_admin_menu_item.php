<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $parentId = DB::table('menu_items')
            ->where('group', 'admin-sidebar')
            ->where('is_group', true)
            ->where('label', 'Advance')
            ->value('id');

        if (! $parentId || DB::table('menu_items')->where('route_name', 'admin.advance.text-cleaner')->exists()) {
            return;
        }

        DB::table('menu_items')->insert([
            'group' => 'admin-sidebar',
            'parent_id' => $parentId,
            'is_group' => false,
            'label' => 'Text Cleaner',
            'icon' => 'sparkles',
            'route_name' => 'admin.advance.text-cleaner',
            'sort_order' => (int) DB::table('menu_items')->where('parent_id', $parentId)->max('sort_order') + 1,
            'is_active' => true,
            'is_short_menu' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('admin-menu:items');
        Cache::forget('admin-menu:short-items');
    }

    public function down(): void
    {
        DB::table('menu_items')->where('route_name', 'admin.advance.text-cleaner')->delete();

        Cache::forget('admin-menu:items');
        Cache::forget('admin-menu:short-items');
    }
};
