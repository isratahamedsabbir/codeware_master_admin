<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which CRM record each customer, product and order is. See App\Models\CrmLink.
        Schema::create('crm_links', function (Blueprint $table) {
            $table->id();
            $table->string('resource', 20);
            $table->unsignedBigInteger('record_id');
            $table->string('external_id', 191)->nullable();
            // Fingerprint of the data both sides last agreed on: an unchanged record is not sent.
            $table->string('last_hash', 64)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['resource', 'record_id']);
            $table->unique(['resource', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_links');
    }
};
