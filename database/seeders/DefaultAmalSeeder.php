<?php

namespace Database\Seeders;

use App\Enums\AmalCategory;
use App\Enums\AmalKind;
use App\Enums\AmalSchedule;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * The journal's default amal list. Text lives in lang/<locale>/amal_defaults.php
 * (rows store NULL so it follows the app language). Inserts only keys that are missing, so
 * it is safe on a fresh install and on an update of an existing database,
 * and never overwrites the user's own edits.
 */
class DefaultAmalSeeder extends Seeder
{
    /** The Friday sunnah, in the order of the day. */
    public const JUMUAH = ['jumuah_ghusl', 'jumuah_attar', 'jumuah_kahf', 'jumuah_early', 'jumuah_dua'];

    public function run(): void
    {
        $existingKeys = DB::table('amal_items')->whereNotNull('key')->pluck('key')->all();
        $now = Date::now();

        $rows = collect(self::items())
            ->reject(fn (array $item): bool => in_array($item['key'], $existingKeys, true))
            ->map(fn (array $item): array => [
                ...$item,
                'schedule_days' => isset($item['schedule_days']) ? json_encode($item['schedule_days']) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('amal_items')->insert($rows);
        }
    }

    /**
     * @return list<array{key: string, category: string, name: null, note: null, tag: null, kind: string, target_count: int, unit: null, schedule: string, schedule_days?: list<int>, sort_order: int}>
     */
    public static function items(): array
    {
        $groups = [
            AmalCategory::FardSalah->value => [
                ['key' => 'fajr'],
                ['key' => 'dhuhr'],
                ['key' => 'asr'],
                ['key' => 'maghrib'],
                ['key' => 'isha'],
            ],
            AmalCategory::Jumuah->value => array_map(
                fn (string $key): array => ['key' => $key, 'schedule' => AmalSchedule::Days->value, 'schedule_days' => [CarbonInterface::FRIDAY]],
                self::JUMUAH,
            ),
            AmalCategory::SunnahSalah->value => [
                ['key' => 'sunnah_muakkadah'],
                ['key' => 'witr'],
                ['key' => 'tahajjud'],
                ['key' => 'duha'],
            ],
            AmalCategory::Quran->value => [
                ['key' => 'tilawah', 'kind' => AmalKind::Counter->value, 'target_count' => 2],
                ['key' => 'tafsir'],
                ['key' => 'hifz'],
            ],
            AmalCategory::Dhikr->value => [
                ['key' => 'morning_adhkar'],
                ['key' => 'evening_adhkar'],
                ['key' => 'post_salah_tasbih'],
                ['key' => 'istighfar', 'kind' => AmalKind::Counter->value, 'target_count' => 100],
                ['key' => 'durood', 'kind' => AmalKind::Counter->value, 'target_count' => 100],
                ['key' => 'bedtime_amal'],
            ],
            AmalCategory::IlmHuquq->value => [
                ['key' => 'ilm'],
                ['key' => 'sadaqah'],
                ['key' => 'family_ties'],
            ],
            AmalCategory::Tazkiyah->value => [
                ['key' => 'guard_tongue'],
                ['key' => 'guard_gaze'],
                [
                    'key' => 'nafl_fast',
                    'schedule' => AmalSchedule::Days->value,
                    'schedule_days' => [CarbonInterface::MONDAY, CarbonInterface::THURSDAY],
                ],
                ['key' => 'self_reckoning'],
            ],
        ];

        $items = [];

        foreach ($groups as $category => $groupItems) {
            foreach ($groupItems as $position => $item) {
                $items[] = [
                    'key' => $item['key'],
                    'category' => $category,
                    'name' => null,
                    'note' => null,
                    'tag' => null,
                    'kind' => $item['kind'] ?? AmalKind::Check->value,
                    'target_count' => $item['target_count'] ?? 1,
                    'unit' => null,
                    'schedule' => $item['schedule'] ?? AmalSchedule::Daily->value,
                    'sort_order' => $position,
                    ...(isset($item['schedule_days']) ? ['schedule_days' => $item['schedule_days']] : []),
                ];
            }
        }

        return $items;
    }
}
