<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every message to and from the CRM: the send queue and the log in one.
        // Holds no customer data, only which record it was about. See App\Models\CrmSync.
        Schema::create('crm_syncs', function (Blueprint $table) {
            $table->id();
            $table->uuid('delivery_id')->unique();
            $table->string('direction', 3);
            $table->string('resource', 20);
            $table->unsignedBigInteger('record_id')->nullable();
            $table->string('event', 40)->nullable();
            $table->string('status', 10)->default('pending');
            // Send even when nothing changed since the last time (Sync all).
            $table->boolean('force')->default(false);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_attempt_at']);
            $table->index(['resource', 'record_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_syncs');
    }
};
