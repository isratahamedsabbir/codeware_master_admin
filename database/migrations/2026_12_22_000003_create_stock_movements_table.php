<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every change to a product's (or one option combination's) stock, with the balance after it. */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // The option combination ("Color: Red · Size: M"), null for the base product.
            $table->string('variation', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // sale, return, purchase, adjustment, damage, initial
            $table->string('type', 20);
            $table->integer('change');
            $table->integer('balance');
            // Cost of one unit at that moment, so old profit figures stay true.
            $table->decimal('unit_cost', 12, 4)->nullable();
            $table->string('supplier', 150)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
