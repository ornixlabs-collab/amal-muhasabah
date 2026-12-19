<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amal_items', function (Blueprint $table) {
            $table->id();
            $table->string('key')->nullable()->unique();
            $table->string('category');
            $table->string('name')->nullable();
            $table->string('note')->nullable();
            $table->string('tag')->nullable();
            $table->string('kind')->default('check');
            $table->unsignedInteger('target_count')->default(1);
            $table->string('unit')->nullable();
            $table->string('schedule')->default('daily');
            $table->json('schedule_days')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'category', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amal_items');
    }
};
