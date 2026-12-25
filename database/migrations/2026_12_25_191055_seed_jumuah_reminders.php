<?php

use Database\Seeders\DefaultReminderSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the Jumuah reminder (Thursday night, all of Friday's sunnah with
 * Al-Kahf) to existing installs; the seeder skips keys already present.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new DefaultReminderSeeder)->run();
    }

    public function down(): void
    {
        DB::table('reminders')->whereIn('key', ['jumuah_sunnah'])->delete();
    }
};
