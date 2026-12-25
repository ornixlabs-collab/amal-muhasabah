<?php

use Database\Seeders\DefaultAmalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the Friday sunnah to the amal list of existing installations. The
 * seeder inserts only missing keys, so the user's own edits stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new DefaultAmalSeeder)->run();
    }

    public function down(): void
    {
        DB::table('amal_items')->whereIn('key', DefaultAmalSeeder::JUMUAH)->delete();
    }
};
