<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reminders and alarms. A built-in reminder has a fixed key (prayer.fajr,
 * tahajjud, …); a custom one is tied to an amal and has key custom.{n}.
 * offset_minutes is relative to the reminder's anchor (a prayer time),
 * time is a fixed clock time (HH:MM), mode is 'auto' or 'fixed' for Tahajjud.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('kind');
            $table->foreignId('amal_item_id')->nullable()->constrained('amal_items')->cascadeOnDelete();
            $table->boolean('enabled')->default(true);
            $table->integer('offset_minutes')->default(0);
            $table->string('time', 5)->nullable();
            $table->string('mode')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
