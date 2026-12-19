<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_muhasabahs', function (Blueprint $table) {
            $table->id();
            $table->date('week_start')->unique();
            $table->unsignedTinyInteger('heart_rating')->nullable();
            $table->text('went_well')->nullable();
            $table->text('shortfalls')->nullable();
            $table->text('tawbah')->nullable();
            $table->json('resolutions')->nullable();
            $table->text('learned')->nullable();
            $table->unsignedInteger('score_done')->default(0);
            $table->unsignedInteger('score_due')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_muhasabahs');
    }
};
