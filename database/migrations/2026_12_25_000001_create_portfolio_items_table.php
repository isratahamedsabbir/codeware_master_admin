<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Projects and case studies share one table: a case study is a project
        // with the challenge / solution / result written out. `type` tells them
        // apart; the slug lives in the shared `slugs` table (HasSlug).
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('project');
            $table->json('title');
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->json('challenge')->nullable();
            $table->json('solution')->nullable();
            $table->json('result')->nullable();
            $table->string('category')->nullable();
            $table->string('client')->nullable();
            $table->string('project_url')->nullable();
            $table->date('completed_on')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('status', 20)->default('inactive');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['type', 'status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_items');
    }
};
