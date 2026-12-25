<?php

namespace Database\Seeders;

use App\Enums\ReminderKind;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The built-in reminders. Prayer reminders ring at the prayer time; the
 * Tahajjud alarm is off until the user turns it on.
 */
class DefaultReminderSeeder extends Seeder
{
    /**
     * @return list<array{key: string, kind: string, enabled: bool, offset_minutes: int, time: ?string, mode: ?string}>
     */
    public static function items(): array
    {
        $prayers = array_map(fn (string $prayer): array => [
            'key' => "prayer.{$prayer}", 'kind' => ReminderKind::Prayer->value, 'enabled' => true, 'offset_minutes' => 0, 'time' => null, 'mode' => null,
        ], ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha']);

        return [
            ...$prayers,
            ['key' => 'tahajjud', 'kind' => ReminderKind::Tahajjud->value, 'enabled' => false, 'offset_minutes' => 0, 'time' => '03:30', 'mode' => 'auto'],
            ['key' => 'morning_adhkar', 'kind' => ReminderKind::MorningAdhkar->value, 'enabled' => true, 'offset_minutes' => 20, 'time' => null, 'mode' => null],
            ['key' => 'evening_adhkar', 'kind' => ReminderKind::EveningAdhkar->value, 'enabled' => true, 'offset_minutes' => 20, 'time' => null, 'mode' => null],
            ['key' => 'bedtime', 'kind' => ReminderKind::Bedtime->value, 'enabled' => true, 'offset_minutes' => 0, 'time' => '22:30', 'mode' => null],
            ['key' => 'nightly_muhasabah', 'kind' => ReminderKind::NightlyMuhasabah->value, 'enabled' => true, 'offset_minutes' => 0, 'time' => '21:30', 'mode' => null],
            ['key' => 'weekly_muhasabah', 'kind' => ReminderKind::WeeklyMuhasabah->value, 'enabled' => true, 'offset_minutes' => 0, 'time' => '20:30', 'mode' => null],
            ['key' => 'sunnah_fast', 'kind' => ReminderKind::SunnahFast->value, 'enabled' => true, 'offset_minutes' => 0, 'time' => '21:00', 'mode' => null],
            ['key' => 'white_days', 'kind' => ReminderKind::WhiteDays->value, 'enabled' => true, 'offset_minutes' => 0, 'time' => '21:00', 'mode' => null],
            ['key' => 'jumuah_kahf', 'kind' => ReminderKind::JumuahKahf->value, 'enabled' => true, 'offset_minutes' => 0, 'time' => '09:00', 'mode' => null],
            ['key' => 'jumuah_leave', 'kind' => ReminderKind::JumuahLeave->value, 'enabled' => true, 'offset_minutes' => 45, 'time' => null, 'mode' => null],
            ['key' => 'jumuah_dua', 'kind' => ReminderKind::JumuahDua->value, 'enabled' => false, 'offset_minutes' => 30, 'time' => null, 'mode' => null],
        ];
    }

    public function run(): void
    {
        $now = now();

        foreach (self::items() as $order => $item) {
            DB::table('reminders')->insertOrIgnore([...$item, 'sort_order' => $order, 'created_at' => $now, 'updated_at' => $now]);
        }
    }
}
