<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * One-off upgrade for a database created while dealers were still called
 * "vendors": renames the tables, columns and stored values in place, so nothing
 * has to be re-seeded. Safe to run twice; does nothing on a fresh database.
 */
class RenameVendorsToDealers extends Command
{
    protected $signature = 'dealers:upgrade';

    protected $description = 'Rename vendor tables, role, menu and demo login to "dealer" on an existing database';

    private const TABLES = [
        'product_vendors' => 'product_dealers',
        'product_vendor_user' => 'product_dealer_user',
        'vendor_documents' => 'dealer_documents',
    ];

    public function handle(): int
    {
        foreach (self::TABLES as $from => $to) {
            if (Schema::hasTable($from) && ! Schema::hasTable($to)) {
                Schema::rename($from, $to);
                $this->line("Table {$from} → {$to}");
            }
        }

        foreach (['product_dealer_user', 'dealer_documents', 'products'] as $table) {
            if (Schema::hasColumn($table, 'vendor_id')) {
                Schema::table($table, fn ($blueprint) => $blueprint->renameColumn('vendor_id', 'dealer_id'));
                $this->line("Column {$table}.vendor_id → dealer_id");
            }
        }

        DB::transaction(function (): void {
            DB::table('roles')->where('name', 'vendor')->update(['name' => 'dealer']);

            DB::table('menu_items')->where('route_name', 'admin.product-vendors')
                ->update(['route_name' => 'admin.product-dealers']);
            DB::table('menu_items')->where('route_name', 'admin.product-dealers')->where('label', 'Vendors')
                ->update(['label' => 'Dealers']);

            // Only the seeded demo records — a real person's address or name is
            // never rewritten.
            DB::table('users')->where('email', 'vendor@admin.com')->where('name', 'Vendor')
                ->update(['name' => 'Dealer']);
            if (DB::table('users')->where('email', 'dealer@admin.com')->doesntExist()) {
                DB::table('users')->where('email', 'vendor@admin.com')->update(['email' => 'dealer@admin.com']);
            }
            DB::table('product_dealers')->where('email', 'vendor@admin.com')->update(['email' => 'dealer@admin.com']);
            if (DB::table('product_dealers')->where('name', 'Default Dealer')->doesntExist()) {
                DB::table('product_dealers')->where('name', 'Default Vendor')->update(['name' => 'Default Dealer']);
            }

            // So `migrate` does not try to create the renamed tables again.
            foreach (DB::table('migrations')->where('migration', 'like', '%vendor%')->get() as $row) {
                DB::table('migrations')->where('id', $row->id)
                    ->update(['migration' => str_replace('vendor', 'dealer', $row->migration)]);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Artisan::call('cache:clear');

        $this->info('Done. Set DEALER_URL in .env (it replaces VENDOR_URL).');

        return self::SUCCESS;
    }
}
