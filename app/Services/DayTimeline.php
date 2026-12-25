<?php

namespace App\Services;

use App\Data\ChecklistEntry;
use App\Data\ChecklistGroup;
use App\Data\DayBlock;
use App\Support\Prayer\PrayerDay;

/**
 * Arranges a day's checklist by time instead of category. The seeded amal
 * have a prayer they go with; the user's own go under "any time".
 */
class DayTimeline
{
    private const BLOCKS = [
        'fajr' => ['fajr', 'morning_adhkar', 'tilawah', 'duha', 'jumuah_ghusl', 'jumuah_attar', 'jumuah_kahf'],
        'dhuhr' => ['jumuah_early', 'dhuhr', 'post_salah_tasbih', 'tafsir', 'ilm', 'sadaqah'],
        'asr' => ['asr', 'evening_adhkar', 'jumuah_dua'],
        'maghrib' => ['maghrib', 'hifz', 'family_ties'],
        'isha' => ['isha', 'witr', 'bedtime_amal', 'self_reckoning', 'tahajjud'],
    ];

    /**
     * @param  list<ChecklistGroup>  $groups
     * @param  ?string  $current  the prayer whose time it is, on today
     * @param  ?string  $next  the next prayer, on today; null on a past day
     * @return list<DayBlock>
     */
    public function arrange(array $groups, PrayerDay $times, ?string $current, ?string $next): array
    {
        $entries = array_merge(...array_map(fn (ChecklistGroup $group): array => $group->entries, $groups));
        $isPastDay = $next === null;
        $now = now();
        $blocks = [];

        foreach (self::BLOCKS as $prayer => $keys) {
            $blocks[] = new DayBlock(
                prayer: $prayer,
                time: $times->at($prayer),
                entries: $this->pick($entries, $keys),
                hasBegun: $isPastDay || $times->at($prayer)->lessThanOrEqualTo($now),
                isNow: ! $isPastDay && $prayer === $current && $times->at($prayer)->lessThanOrEqualTo($now),
                isNext: $prayer === $next && $times->at($prayer)->greaterThan($now),
            );
        }

        $placed = array_merge(...array_values(self::BLOCKS));
        $anyTime = array_values(array_filter($entries, fn (ChecklistEntry $entry): bool => ! in_array($entry->item->key, $placed, true)));

        return $anyTime === [] ? $blocks : [...$blocks, new DayBlock(null, null, $anyTime)];
    }

    /**
     * @param  list<ChecklistEntry>  $entries
     * @param  list<string>  $keys
     * @return list<ChecklistEntry> in the order of $keys
     */
    private function pick(array $entries, array $keys): array
    {
        $picked = array_filter($entries, fn (ChecklistEntry $entry): bool => in_array($entry->item->key, $keys, true));
        usort($picked, fn (ChecklistEntry $a, ChecklistEntry $b): int => array_search($a->item->key, $keys, true) <=> array_search($b->item->key, $keys, true));

        return $picked;
    }
}
