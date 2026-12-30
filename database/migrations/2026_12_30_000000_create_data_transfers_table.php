<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per queued CSV import or export: what it is, how far it got,
        // and where its file is. See App\Models\DataTransfer.
        Schema::create('data_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 10);
            $table->string('handler');
            $table->string('label');
            $table->string('status', 12)->default('queued');
            $table->json('options')->nullable();
            $table->string('source_path')->nullable();
            // The finished export, or an import's sheet of failed rows.
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('total_rows')->nullable();
            $table->unsignedInteger('processed_rows')->default(0);
            $table->json('result')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'direction', 'handler']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_transfers');
    }
};
