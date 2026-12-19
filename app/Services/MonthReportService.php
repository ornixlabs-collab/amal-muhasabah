<?php

namespace App\Services;

use App\Data\HeatmapRow;
use App\Data\ItemScore;
use App\Data\ItemStreak;
use App\Data\MonthReport;
use App\Data\WeekDay;
use App\Data\WeekReport;
use App\Data\WeekRow;
use App\Enums\AmalCategory;
use App\Models\AmalItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/**
 * Builds the monthly review from the weekly reports, so the month and its
 * weeks can never disagree.
 */
class MonthReportService
{
    /** Fewer due days than this say too little to call an amal consistent or weak. */
    private const MIN_DUE_TO_RANK = 3;

    /** A streak shorter than this is not worth showing. */
    private const MIN_STREAK = 2;

    private const STREAKS_SHOWN = 3;

    public function __construct(
        private WeekReportService $weeks,
        private StreakService $streaks,
    ) {}

    public function forMonth(CarbonInterface $date): MonthReport
    {
        $month = CarbonImmutable::parse($date->format('Y-m-01'));
        $today = CarbonImmutable::parse(Date::today()->toDateString());
        $weeks = array_map(fn (CarbonImmutable $start): WeekReport => $this->weeks->forWeek($start), $this->weekStarts($month));
        $scores = $this->itemScores($weeks);
        $ranked = array_values(array_filter($scores, fn (ItemScore $score): bool => $score->due >= self::MIN_DUE_TO_RANK));
        $mostConsistent = $this->pick($ranked, best: true);
        $weakest = $this->pick(array_values(array_filter($ranked, fn (ItemScore $score): bool => $score !== $mostConsistent)), best: false);

        return new MonthReport(
            month: $month,
            weeks: $weeks,
            heatmap: $this->heatmap($weeks),
            done: array_sum(array_map(fn (WeekReport $week): int => $week->done, $weeks)),
            due: array_sum(array_map(fn (WeekReport $week): int => $week->due, $weeks)),
            fullDays: $this->fullDays($weeks),
            mostConsistent: $mostConsistent,
            weakest: $weakest,
            streaks: $month->isSameMonth($today) ? $this->runningStreaks() : [],
            hasStarted: $weeks !== [] && ! $weeks[0]->start->greaterThan($today),
            isCurrentMonth: $month->isSameMonth($today),
        );
    }

    /**
     * Saturdays of the month.
     *
     * @return list<CarbonImmutable>
     */
    private function weekStarts(CarbonImmutable $month): array
    {
        $starts = [];
        $first = $month->dayOfWeek === CarbonInterface::SATURDAY ? $month : $month->next(CarbonInterface::SATURDAY);

        for ($start = $first; $start->isSameMonth($month); $start = $start->addWeek()) {
            $starts[] = $start;
        }

        return $starts;
    }

    /**
     * @param  list<WeekReport>  $weeks
     * @return list<ItemScore>
     */
    private function itemScores(array $weeks): array
    {
        $totals = [];

        foreach ($weeks as $week) {
            foreach ($week->sections as $section) {
                foreach ($section->rows as $row) {
                    $id = $row->item->id;
                    $totals[$id] ??= ['item' => $row->item, 'done' => 0, 'due' => 0];
                    $totals[$id]['done'] += $row->done;
                    $totals[$id]['due'] += $row->due;
                }
            }
        }

        return array_values(array_map(fn (array $total): ItemScore => new ItemScore($total['item'], $total['done'], $total['due']), $totals));
    }

    /**
     * Highest (or lowest) ratio; more done days break a tie, then journal order.
     *
     * @param  list<ItemScore>  $scores  in journal order
     */
    private function pick(array $scores, bool $best): ?ItemScore
    {
        $picked = null;

        foreach ($scores as $score) {
            if ($picked === null) {
                $picked = $score;

                continue;
            }

            $comparison = [$score->ratio(), $score->done] <=> [$picked->ratio(), $picked->done];

            if ($best ? $comparison > 0 : $comparison < 0) {
                $picked = $score;
            }
        }

        return $picked;
    }

    /**
     * @param  list<WeekReport>  $weeks
     * @return list<HeatmapRow>
     */
    private function heatmap(array $weeks): array
    {
        $rows = [];

        foreach (AmalCategory::cases() as $category) {
            $cells = [];
            $present = false;

            foreach ($weeks as $week) {
                $done = 0;
                $due = 0;

                foreach ($week->sections as $section) {
                    if ($section->category !== $category) {
                        continue;
                    }

                    $present = true;
                    $done += array_sum(array_map(fn (WeekRow $row): int => $row->done, $section->rows));
                    $due += array_sum(array_map(fn (WeekRow $row): int => $row->due, $section->rows));
                }

                $cells[] = $due === 0 ? null : (float) ($done / $due);
            }

            if ($present) {
                $rows[] = new HeatmapRow($category, $cells);
            }
        }

        return $rows;
    }

    /**
     * Days on which every due amal was done.
     *
     * @param  list<WeekReport>  $weeks
     */
    private function fullDays(array $weeks): int
    {
        $count = 0;

        foreach ($weeks as $week) {
            $count += count(array_filter(
                $week->days,
                fn (WeekDay $day): bool => $day->progress !== null && $day->progress->total > 0 && $day->progress->done === $day->progress->total,
            ));
        }

        return $count;
    }

    /**
     * @return list<ItemStreak>
     */
    private function runningStreaks(): array
    {
        return AmalItem::activeInJournalOrder()
            ->map(fn (AmalItem $item): ItemStreak => new ItemStreak($item, $this->streaks->forItem($item)))
            ->filter(fn (ItemStreak $entry): bool => $entry->streak->current >= self::MIN_STREAK)
            ->sortByDesc(fn (ItemStreak $entry): int => $entry->streak->current)
            ->take(self::STREAKS_SHOWN)
            ->values()
            ->all();
    }
}
