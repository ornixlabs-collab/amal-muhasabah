<?php

namespace App\Services;

use App\Data\ChecklistEntry;
use App\Data\ChecklistGroup;
use App\Enums\AmalSchedule;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Support\JournalWeek;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Builds the checklist for a day: every active amal scheduled that day,
 * grouped by journal category, with its log. A weekly amal done on any day
 * of the journal week counts as done on every day of that week.
 *
 * The Today screen asks for one day, the Week screen for seven; both go
 * through build() so they always agree.
 */
class ChecklistService
{
    /**
     * @return list<ChecklistGroup>
     */
    public function forDate(CarbonInterface $date): array
    {
        $items = AmalItem::activeInJournalOrder();

        return $this->build($date, $items, $this->weekLogs($date, $items));
    }

    /**
     * The seven checklists of the journal week containing $date, keyed Y-m-d.
     *
     * @return array<string, list<ChecklistGroup>>
     */
    public function forWeek(CarbonInterface $date): array
    {
        $items = AmalItem::activeInJournalOrder();
        $logs = $this->weekLogs($date, $items);
        $start = JournalWeek::startOf($date);
        $week = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $day = $start->addDays($offset);
            $week[$day->toDateString()] = $this->build($day, $items, $logs);
        }

        return $week;
    }

    /**
     * @param  Collection<int, AmalItem>  $items  active items in journal order
     * @param  Collection<int, DailyLog>  $weekLogs  every log of those items in the date's journal week
     * @return list<ChecklistGroup>
     */
    public function build(CarbonInterface $date, Collection $items, Collection $weekLogs): array
    {
        $day = $date->toDateString();
        $due = $items->filter(fn (AmalItem $item): bool => $item->isScheduledOn($date))->values();

        if ($due->isEmpty()) {
            return [];
        }

        $logsToday = $weekLogs->filter(fn (DailyLog $log): bool => $log->date === $day)->keyBy('amal_item_id');
        $itemsById = $items->keyBy('id');
        $weeklyDoneElsewhere = $weekLogs
            ->filter(fn (DailyLog $log): bool => $log->date !== $day
                && $itemsById->get($log->amal_item_id)?->schedule === AmalSchedule::Weekly
                && $itemsById->get($log->amal_item_id)->isDoneBy($log))
            ->pluck('amal_item_id')
            ->unique()
            ->all();

        return $due
            ->groupBy(fn (AmalItem $item): string => $item->category->value)
            ->map(fn (Collection $group): ChecklistGroup => new ChecklistGroup(
                $group->first()->category,
                $group->map(fn (AmalItem $item): ChecklistEntry => $this->entryFor(
                    $item,
                    $logsToday->get($item->id),
                    in_array($item->id, $weeklyDoneElsewhere, true),
                ))->values()->all(),
            ))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, AmalItem>  $items
     * @return Collection<int, DailyLog>
     */
    public function weekLogs(CarbonInterface $date, Collection $items): Collection
    {
        if ($items->isEmpty()) {
            return new Collection;
        }

        $start = JournalWeek::startOf(CarbonImmutable::parse($date->toDateString()));

        return DailyLog::query()
            ->whereIn('amal_item_id', $items->pluck('id'))
            ->whereBetween('date', [$start->toDateString(), $start->addDays(6)->toDateString()])
            ->get()
            ->toBase();
    }

    private function entryFor(AmalItem $item, ?DailyLog $log, bool $doneOnAnotherDay): ChecklistEntry
    {
        $doneToday = $item->isDoneBy($log);

        return new ChecklistEntry(
            item: $item,
            log: $log,
            isDone: $doneToday || $doneOnAnotherDay,
            doneOnAnotherDay: ! $doneToday && $doneOnAnotherDay,
        );
    }
}
