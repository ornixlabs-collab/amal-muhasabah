<?php

use Database\Seeders\DefaultAmalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the default amal list. Runs on device at app start (there is no
 * db:seed on device), once per installation.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new DefaultAmalSeeder)->run();
    }

    public function down(): void
    {
        $keys = array_column(DefaultAmalSeeder::items(), 'key');

        DB::table('amal_items')->whereIn('key', $keys)->delete();
    }
};
