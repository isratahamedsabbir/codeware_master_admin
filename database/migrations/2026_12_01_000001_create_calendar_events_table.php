<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each row belongs to exactly one user: the admin Calendar only ever
        // reads and writes the signed-in user's own reminders.
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 80);
            $table->string('notes', 200)->nullable();
            $table->date('date');
            $table->string('time', 5)->nullable(); // "HH:MM", null = all day
            $table->string('color', 16)->default('emerald');
            $table->unsignedSmallInteger('lead')->default(0); // minutes to alert before `time`
            $table->boolean('done')->default(false);
            $table->boolean('notified')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
