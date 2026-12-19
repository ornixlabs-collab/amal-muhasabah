<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A seeded amal stores NULL for text the user has not changed, so the text
 * can follow the app language (see lang/<locale>/amal_defaults.php).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('amal_items', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('amal_items', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
        });
    }
};
