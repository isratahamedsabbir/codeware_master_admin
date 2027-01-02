<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('dealer_id')->nullable()->constrained('product_dealers')->nullOnDelete();
            $table->string('sku')->nullable()->unique();
            // What a scanner reads off the pack (EAN/UPC…); the POS finds a product by it.
            $table->string('barcode', 64)->nullable()->unique();
            $table->json('name');
            $table->json('excerpt')->nullable();
            $table->json('description')->nullable();
            $table->json('specifications')->nullable();
            $table->json('benefits')->nullable();
            $table->json('usage_instructions')->nullable();
            $table->json('variations')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('datasheet_url')->nullable();
            $table->string('status', 20)->default('active');
            $table->string('product_type', 20)->default('physical');
            // new | used
            $table->string('product_condition', 10)->default('new');
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('discount_price', 10, 2)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            // What one unit costs us (moving average); never leaves the admin.
            $table->decimal('cost_price', 12, 4)->nullable();
            // "Low stock" at or below this many; null = the site-wide figure.
            $table->unsignedInteger('reorder_level')->nullable();
            // Cost and reorder level of single options, keyed by App\Support\Stock::key().
            $table->json('variation_inventory')->nullable();
            // in | low | out, kept up to date by Product itself.
            $table->string('stock_status', 5)->default('in')->index();
            $table->boolean('charge_shipping')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_upcoming')->default(false);
            // Template under themes/{slug}/views/landing/ shown to campaign visits; null = default.
            $table->string('landing_page', 60)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
