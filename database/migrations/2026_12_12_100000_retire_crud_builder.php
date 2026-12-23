<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The CRUD Builder is gone. This clears what it left behind on a database that
 * already had it: the generated `crud_*` tables, the `cruds` definition table and
 * the Features row. A fresh install never creates any of them, so it is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cruds')) {
            foreach (DB::table('cruds')->pluck('table_name') as $table) {
                // Only ever drops tables the builder itself named.
                if (is_string($table) && str_starts_with($table, 'crud_')) {
                    Schema::dropIfExists($table);
                }
            }

            Schema::drop('cruds');
        }

        if (Schema::hasTable('features')) {
            DB::table('features')->where('key', 'crud')->delete();
        }

        DB::table('settings')->where('key', 'feature_crud')->delete();

        \App\Models\Feature::flushEnabledMap();
        Cache::forget('setting:feature_crud');
    }

    public function down(): void
    {
        // The builder's code is removed; nothing to restore.
    }
};
