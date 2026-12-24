<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Adds the Portfolio group (Projects, Case Studies) to an existing admin sidebar. */
    public function up(): void
    {
        if (DB::table('menu_items')->where('route_name', 'admin.portfolio.projects')->exists()
            || ! DB::table('menu_items')->where('group', 'admin-sidebar')->exists()) {
            return;
        }

        $groupId = DB::table('menu_items')->insertGetId([
            'group' => 'admin-sidebar',
            'is_group' => true,
            'label' => 'Portfolio',
            'sort_order' => 10,
            'is_active' => true,
            'is_short_menu' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([['Projects', 'briefcase', 'admin.portfolio.projects'], ['Case Studies', 'document-magnifying-glass', 'admin.portfolio.case-studies']] as $i => [$label, $icon, $route]) {
            DB::table('menu_items')->insert([
                'group' => 'admin-sidebar',
                'parent_id' => $groupId,
                'is_group' => false,
                'label' => $label,
                'icon' => $icon,
                'route_name' => $route,
                'sort_order' => $i + 1,
                'is_active' => true,
                'is_short_menu' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Cache::forget('admin-menu:items');
        Cache::forget('admin-menu:short-items');
    }

    public function down(): void
    {
        $ids = DB::table('menu_items')->whereIn('route_name', ['admin.portfolio.projects', 'admin.portfolio.case-studies'])->pluck('parent_id');
        DB::table('menu_items')->whereIn('route_name', ['admin.portfolio.projects', 'admin.portfolio.case-studies'])->delete();
        DB::table('menu_items')->whereIn('id', $ids)->where('label', 'Portfolio')->delete();

        Cache::forget('admin-menu:items');
        Cache::forget('admin-menu:short-items');
    }
};
