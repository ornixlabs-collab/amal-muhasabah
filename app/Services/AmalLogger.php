<?php

namespace App\Services;

use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Support\JournalWeek;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Every write to the daily log goes through here, so "done" always agrees
 * with the item's kind (a counter is done once it reaches its target).
 *
 * Weekly items keep one log per journal week: the earliest log of that
 * week is reused on later days, so a weekly counter adds up across days
 * and unticking clears the whole week.
 */
class AmalLogger
{
    /**
     * Mark done, leaving an amal that is already done as it is. Used by the
     * notification "done" button, which must never untick.
     */
    public function complete(AmalItem $item, CarbonInterface $date): DailyLog
    {
        $this->guardNotFuture($date);
        $log = $this->logFor($item, $date);

        return $item->isDoneBy($log) ? $log : $this->markDone($item, $log);
    }

    /**
     * Tick or untick. A counter fills to its target, or clears to zero.
     */
    public function toggle(AmalItem $item, CarbonInterface $date): DailyLog
    {
        $this->guardNotFuture($date);

        if ($this->isWeekly($item)) {
            return DB::transaction(function () use ($item, $date): DailyLog {
                $weekLogs = $this->weekLogs($item, $date);

                if ($weekLogs->contains(fn (DailyLog $log): bool => $item->isDoneBy($log))) {
                    return $this->clear($item, $weekLogs) ?? $this->logFor($item, $date);
                }

                return $this->markDone($item, $weekLogs->first() ?? $this->newLog($item, $date));
            });
        }

        $log = $this->logFor($item, $date);

        return $item->isDoneBy($log)
            ? $this->save($log, $item, count: 0, done: false)
            : $this->markDone($item, $log);
    }

    public function increment(AmalItem $item, CarbonInterface $date, int $by = 1): DailyLog
    {
        $this->guardNotFuture($date);
        $log = $this->logFor($item, $date);

        return $this->save($log, $item, count: $log->count + max(1, $by), done: $log->done);
    }

    public function reset(AmalItem $item, CarbonInterface $date): DailyLog
    {
        $this->guardNotFuture($date);

        if ($this->isWeekly($item)) {
            return $this->clear($item, $this->weekLogs($item, $date)) ?? $this->logFor($item, $date);
        }

        return $this->save($this->logFor($item, $date), $item, count: 0, done: false);
    }

    public function toggleTag(AmalItem $item, CarbonInterface $date): DailyLog
    {
        $this->guardNotFuture($date);
        $log = $this->logFor($item, $date);
        $log->tagged = ! $log->tagged;
        $log->save();

        return $log;
    }

    /**
     * The log a write on this date should change: the week's log for weekly
     * items, otherwise the log of that exact date.
     */
    private function logFor(AmalItem $item, CarbonInterface $date): DailyLog
    {
        if ($this->isWeekly($item)) {
            return $this->weekLogs($item, $date)->first() ?? $this->newLog($item, $date);
        }

        return DailyLog::firstOrNew([
            'amal_item_id' => $item->id,
            'date' => $date->toDateString(),
        ]);
    }

    private function newLog(AmalItem $item, CarbonInterface $date): DailyLog
    {
        return new DailyLog(['amal_item_id' => $item->id, 'date' => $date->toDateString()]);
    }

    /**
     * @return Collection<int, DailyLog> earliest first
     */
    private function weekLogs(AmalItem $item, CarbonInterface $date): Collection
    {
        return DailyLog::query()
            ->where('amal_item_id', $item->id)
            ->whereBetween('date', [JournalWeek::startOf($date)->toDateString(), JournalWeek::endOf($date)->toDateString()])
            ->orderBy('date')
            ->get();
    }

    /**
     * Zero every given log; returns the first one, or null if there were none.
     *
     * @param  Collection<int, DailyLog>  $logs
     */
    private function clear(AmalItem $item, Collection $logs): ?DailyLog
    {
        $logs->each(fn (DailyLog $log): DailyLog => $this->save($log, $item, count: 0, done: false));

        return $logs->first();
    }

    private function markDone(AmalItem $item, DailyLog $log): DailyLog
    {
        return $this->save($log, $item, count: $item->isCounter() ? max($log->count, $item->target_count) : $log->count, done: true);
    }

    /**
     * Counters derive "done" from the count; checks keep the given flag.
     */
    private function save(DailyLog $log, AmalItem $item, int $count, bool $done): DailyLog
    {
        $log->count = $count;
        $log->done = $item->isCounter() ? $count >= $item->target_count : $done;
        $log->save();

        return $log;
    }

    private function isWeekly(AmalItem $item): bool
    {
        return $item->schedule === AmalSchedule::Weekly;
    }

    private function guardNotFuture(CarbonInterface $date): void
    {
        if ($date->toDateString() > Date::today()->toDateString()) {
            throw new InvalidArgumentException('Amal cannot be logged for a future date.');
        }
    }
}
