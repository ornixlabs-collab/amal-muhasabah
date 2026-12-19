<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logs', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('amal_item_id')->constrained()->cascadeOnDelete();
            $table->boolean('done')->default(false);
            $table->unsignedInteger('count')->default(0);
            $table->boolean('tagged')->default(false);
            $table->timestamps();

            $table->unique(['date', 'amal_item_id']);
            $table->index('amal_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_logs');
    }
};
