<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One label per user per day, shown beside the date on the Calendar
        // (Holiday, Birthday, a custom word…). Private to its user_id.
        Schema::create('calendar_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('label', 16);
            $table->string('emoji', 8)->nullable();
            $table->string('color', 16)->default('emerald');
            $table->timestamps();

            $table->unique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_badges');
    }
};
