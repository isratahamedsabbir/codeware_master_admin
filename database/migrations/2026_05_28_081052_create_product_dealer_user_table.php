<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which users can access which dealers' portal (see App\Livewire\Dealer\*)
     * — many-to-many, since a user can be assigned to more than one dealer.
     */
    public function up(): void
    {
        Schema::create('product_dealer_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dealer_id')->constrained('product_dealers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['dealer_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_dealer_user');
    }
};
