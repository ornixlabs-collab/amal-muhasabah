<?php

use Database\Seeders\DefaultReminderSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the Friday reminders (Al-Kahf, leaving for the masjid, the hour of
 * acceptance) to existing installs; the seeder skips keys already present.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new DefaultReminderSeeder)->run();
    }

    public function down(): void
    {
        DB::table('reminders')->whereIn('key', ['jumuah_kahf', 'jumuah_leave', 'jumuah_dua'])->delete();
    }
};
