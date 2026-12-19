<?php

namespace App\Services;

use App\Data\ChecklistEntry;
use App\Data\ChecklistGroup;
use App\Data\WeekDay;
use App\Data\WeekReport;
use App\Data\WeekRow;
use App\Data\WeekSection;
use App\Enums\AmalCategory;
use App\Enums\AmalSchedule;
use App\Enums\WeekCell;
use App\Models\AmalItem;
use App\Support\JournalWeek;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/**
 * Builds the weekly grid from the same per-day checklists the Today screen
 * uses, so a cell and the Today row for that day never disagree.
 */
class WeekReportService
{
    public function __construct(
        private ChecklistService $checklist,
        private Scoring $scoring,
    ) {}

    public function forWeek(CarbonInterface $date): WeekReport
    {
        $start = JournalWeek::startOf($date);
        $today = CarbonImmutable::parse(Date::today()->toDateString());
        $items = AmalItem::activeInJournalOrder();
        $logs = $this->checklist->weekLogs($start, $items);

        $days = [];
        $entriesByDay = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $day = $start->addDays($offset);
            $key = $day->toDateString();
            $isFuture = $day->greaterThan($today);
            $groups = $isFuture ? [] : $this->checklist->build($day, $items, $logs);

            $entriesByDay[$key] = $this->entriesById($groups);
            $days[] = new WeekDay(
                date: $day,
                progress: $isFuture ? null : $this->scoring->forGroups($groups),
                isToday: $day->isSameDay($today),
                isFuture: $isFuture,
            );
        }

        $rows = $items->map(fn (AmalItem $item): WeekRow => $this->rowFor($item, $days, $entriesByDay))->all();
        $sections = $this->sections($rows);

        return new WeekReport(
            start: $start,
            days: $days,
            sections: $sections,
            done: array_sum(array_map(fn (WeekRow $row): int => $row->done, $rows)),
            due: array_sum(array_map(fn (WeekRow $row): int => $row->due, $rows)),
            isCurrentWeek: $start->isSameDay(JournalWeek::startOf($today)),
        );
    }

    /**
     * @param  list<WeekDay>  $days
     * @param  array<string, array<int, ChecklistEntry>>  $entriesByDay
     */
    private function rowFor(AmalItem $item, array $days, array $entriesByDay): WeekRow
    {
        $cells = [];

        foreach ($days as $day) {
            $key = $day->date->toDateString();
            $cells[$key] = $this->cellFor($item, $day, $entriesByDay[$key][$item->id] ?? null);
        }

        $doneDays = count(array_filter($cells, fn (WeekCell $cell): bool => $cell === WeekCell::Done));

        if ($item->schedule === AmalSchedule::Weekly) {
            $started = in_array(true, array_map(fn (WeekDay $day): bool => ! $day->isFuture, $days), true);

            return new WeekRow($item, $cells, done: min(1, $doneDays), due: $started ? 1 : 0);
        }

        $due = count(array_filter($cells, fn (WeekCell $cell): bool => in_array($cell, [WeekCell::Done, WeekCell::Missed], true)));

        return new WeekRow($item, $cells, done: $doneDays, due: $due);
    }

    private function cellFor(AmalItem $item, WeekDay $day, ?ChecklistEntry $entry): WeekCell
    {
        return match (true) {
            $day->isFuture => WeekCell::Future,
            $entry === null => WeekCell::Off,
            $entry->doneOnAnotherDay => WeekCell::Covered,
            $entry->isDone => WeekCell::Done,
            $item->schedule === AmalSchedule::Weekly => WeekCell::Open,
            default => WeekCell::Missed,
        };
    }

    /**
     * @param  list<ChecklistGroup>  $groups
     * @return array<int, ChecklistEntry> keyed by amal item id
     */
    private function entriesById(array $groups): array
    {
        $entries = [];

        foreach ($groups as $group) {
            foreach ($group->entries as $entry) {
                $entries[$entry->item->id] = $entry;
            }
        }

        return $entries;
    }

    /**
     * @param  list<WeekRow>  $rows  in journal order
     * @return list<WeekSection>
     */
    private function sections(array $rows): array
    {
        $sections = [];

        foreach (AmalCategory::cases() as $category) {
            $inCategory = array_values(array_filter($rows, fn (WeekRow $row): bool => $row->item->category === $category));

            if ($inCategory !== []) {
                $sections[] = new WeekSection($category, $inCategory);
            }
        }

        return $sections;
    }
}
