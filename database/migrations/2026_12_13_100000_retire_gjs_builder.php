<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The drag-and-drop Builder is gone. Clears what it left on a database that already
 * had it: the `builders` table, `pages.builder_id`, its menu item and Features row.
 * A fresh install never creates any of them, so it is a no-op there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('builders');

        if (Schema::hasColumn('pages', 'builder_id')) {
            Schema::table('pages', function ($table) {
                $table->dropIndex(['builder_id']);
                $table->dropColumn('builder_id');
            });
        }

        if (Schema::hasTable('menu_items')) {
            DB::table('menu_items')->where('route_name', 'admin.builders')->delete();
        }

        if (Schema::hasTable('features')) {
            DB::table('features')->where('key', 'builder')->delete();
        }

        DB::table('settings')->where('key', 'feature_builder')->delete();
        DB::table('slugs')->where('sluggable_type', 'like', '%BuilderDesign')->delete();

        \App\Models\Feature::flushEnabledMap();
        Cache::forget('setting:feature_builder');
    }

    public function down(): void
    {
        // The builder's code is removed; nothing to restore.
    }
};
