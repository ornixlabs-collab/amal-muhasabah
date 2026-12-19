<?php

use Database\Seeders\DefaultReminderSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the built-in reminders, once per installation (no db:seed on device).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new DefaultReminderSeeder)->run();
    }

    public function down(): void
    {
        DB::table('reminders')->whereIn('key', array_column(DefaultReminderSeeder::items(), 'key'))->delete();
    }
};
