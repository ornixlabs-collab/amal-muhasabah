<?php

namespace App\Services;

use App\Data\ItemStreak;
use App\Data\WeekReport;
use App\Data\WeekRow;
use App\Data\WeekSection;
use App\Support\BanglaNumber;
use App\Support\DateText;
use Carbon\CarbonInterface;

/**
 * Plain-text summaries of a week or a month, for the share sheet (a
 * message to oneself, a study circle, or a printed journal).
 */
class ReportExporter
{
    public function __construct(
        private WeekReportService $weeks,
        private MonthReportService $months,
    ) {}

    public function week(CarbonInterface $date): string
    {
        $report = $this->weeks->forWeek($date);
        $lines = [
            __('settings.reports.week_heading', ['range' => DateText::range($report->start, $report->end())]),
            __('settings.reports.score', ['percent' => BanglaNumber::percent($report->ratio()), 'fraction' => BanglaNumber::fraction($report->done, $report->due)]),
            '',
        ];

        foreach ($report->sections as $section) {
            $lines = [...$lines, ...$this->sectionLines($section)];
        }

        return $this->finish($lines);
    }

    public function month(CarbonInterface $date): string
    {
        $report = $this->months->forMonth($date);
        $lines = [
            __('settings.reports.month_heading', ['month' => DateText::month($report->month)]),
            __('settings.reports.score', ['percent' => BanglaNumber::percent($report->ratio()), 'fraction' => BanglaNumber::fraction($report->done, $report->due)]),
            __('settings.reports.full_days', ['days' => BanglaNumber::digits($report->fullDays)]),
            '',
            __('settings.reports.weeks'),
        ];

        foreach ($report->weeks as $week) {
            /** @var WeekReport $week */
            $lines[] = '◆ '.DateText::range($week->start, $week->end()).': '.BanglaNumber::percent($week->ratio());
        }

        if ($report->mostConsistent !== null) {
            $lines[] = '';
            $lines[] = __('settings.reports.consistent', ['name' => $report->mostConsistent->item->name, 'percent' => BanglaNumber::percent($report->mostConsistent->ratio())]);
        }
        if ($report->weakest !== null) {
            $lines[] = __('settings.reports.weakest', ['name' => $report->weakest->item->name, 'percent' => BanglaNumber::percent($report->weakest->ratio())]);
        }

        if ($report->streaks !== []) {
            $lines[] = '';
            $lines[] = __('settings.reports.streaks');
            foreach ($report->streaks as $streak) {
                /** @var ItemStreak $streak */
                $lines[] = '◆ '.__('settings.reports.streak', ['name' => $streak->item->name, 'days' => BanglaNumber::digits($streak->streak->current)]);
            }
        }

        return $this->finish($lines);
    }

    /**
     * @return list<string>
     */
    private function sectionLines(WeekSection $section): array
    {
        $lines = ['◆ '.$section->category->label()];

        foreach ($section->rows as $row) {
            /** @var WeekRow $row */
            $lines[] = '   '.$row->item->name.' — '.BanglaNumber::fraction($row->done, $row->due);
        }
        $lines[] = '';

        return $lines;
    }

    /**
     * @param  list<string>  $lines
     */
    private function finish(array $lines): string
    {
        $lines[] = '';
        $lines[] = '— '.__('app.name');

        return implode("\n", $lines);
    }
}
