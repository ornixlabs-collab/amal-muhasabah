<?php

namespace App\Services;

use App\Data\Streak;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use App\Models\DailyLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

/**
 * Streaks count only the days an amal is scheduled, so a Monday/Thursday
 * fast is not broken by the days in between. A weekly amal has no daily
 * streak. Today never breaks a streak while it is still open.
 */
class StreakService
{
    /** Calendar days are walked in UTC, where every day is exactly this long. */
    private const SECONDS_PER_DAY = 86_400;

    public function forItem(AmalItem $item): Streak
    {
        if ($item->schedule === AmalSchedule::Weekly) {
            return new Streak(0, 0);
        }

        $doneDates = $this->doneDates($item);

        if ($doneDates === []) {
            return new Streak(0, 0);
        }

        $days = $this->scheduledDays($item, min(array_keys($doneDates)));

        return new Streak(
            current: $this->currentRun($days, $doneDates),
            best: $this->longestRun($days, $doneDates),
        );
    }

    /**
     * Longest run of days on which every given daily amal was done.
     *
     * @param  Collection<int, AmalItem>  $items
     */
    public function longestJointRun(Collection $items): int
    {
        if ($items->isEmpty()) {
            return 0;
        }

        $sets = $items->map(fn (AmalItem $item): array => $this->doneDates($item))->all();
        $shared = array_intersect_key(...array_values($sets));

        if ($shared === []) {
            return 0;
        }

        $days = $this->calendarDays(min(array_keys($shared)));

        return $this->longestRun($days, $shared);
    }

    /**
     * @return array<string, true> keyed Y-m-d
     */
    private function doneDates(AmalItem $item): array
    {
        $query = DailyLog::query()->where('amal_item_id', $item->id);

        $item->isCounter()
            ? $query->where('count', '>=', $item->target_count)
            : $query->where('done', true);

        return array_fill_keys($query->pluck('date')->all(), true);
    }

    /**
     * Scheduled days from $from to today, oldest first.
     *
     * @return list<string>
     */
    private function scheduledDays(AmalItem $item, string $from): array
    {
        if ($item->schedule !== AmalSchedule::Days) {
            return $this->calendarDays($from);
        }

        $weekdays = $item->schedule_days ?? [];

        return array_values(array_filter(
            $this->calendarDays($from),
            fn (string $day): bool => in_array((int) gmdate('w', (int) strtotime($day.' UTC')), $weekdays, true),
        ));
    }

    /**
     * @return list<string>
     */
    private function calendarDays(string $from): array
    {
        $last = (int) strtotime(Date::today()->toDateString().' UTC');
        $days = [];

        for ($day = (int) strtotime($from.' UTC'); $day <= $last; $day += self::SECONDS_PER_DAY) {
            $days[] = gmdate('Y-m-d', $day);
        }

        return $days;
    }

    /**
     * @param  list<string>  $days  oldest first, ending today
     * @param  array<string, true>  $doneDates
     */
    private function currentRun(array $days, array $doneDates): int
    {
        $today = Date::today()->toDateString();
        $run = 0;

        foreach (array_reverse($days) as $day) {
            if (isset($doneDates[$day])) {
                $run++;
            } elseif ($day !== $today) {
                break;
            }
        }

        return $run;
    }

    /**
     * @param  list<string>  $days  oldest first
     * @param  array<string, true>  $doneDates
     */
    private function longestRun(array $days, array $doneDates): int
    {
        $best = 0;
        $run = 0;

        foreach ($days as $day) {
            $run = isset($doneDates[$day]) ? $run + 1 : 0;
            $best = max($best, $run);
        }

        return $best;
    }
}
