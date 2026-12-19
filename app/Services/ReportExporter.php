<?php

namespace App\Services;

use App\Data\ItemScore;
use App\Data\ItemStreak;
use App\Data\WeekDay;
use App\Data\WeekReport;
use App\Data\WeekRow;
use App\Data\WeekSection;
use App\Enums\WeekCell;
use App\Support\BanglaNumber;
use App\Support\DateText;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/**
 * Describes a week or a month as a page for the amal/device plugin to draw
 * as a PDF: a header, then blocks of rows. A row has a label and a value,
 * with either a cell per day or a ratio shown as a bar.
 *
 * @phpstan-type Row array{label: string, value: string, cells?: list<string>, ratio?: float}
 * @phpstan-type Block array{heading: string, columns?: list<string>, rows: list<Row>}
 * @phpstan-type Page array{app: string, heading: string, summary: string, percent: string, blocks: list<Block>, footer: string}
 */
class ReportExporter
{
    public function __construct(
        private WeekReportService $weeks,
        private MonthReportService $months,
    ) {}

    /**
     * @return Page
     */
    public function week(CarbonInterface $date): array
    {
        $report = $this->weeks->forWeek($date);
        $columns = array_map(fn (WeekDay $day): string => DateText::shortWeekday($day->date), $report->days);

        return $this->page(
            __('settings.reports.week_heading', ['range' => DateText::range($report->start, $report->end())]),
            __('settings.reports.score', ['fraction' => BanglaNumber::fraction($report->done, $report->due)]),
            $report->ratio(),
            array_map(fn (WeekSection $section): array => [
                'heading' => $section->category->label(),
                'columns' => $columns,
                'rows' => array_map($this->weekRow(...), $section->rows),
            ], $report->sections),
        );
    }

    /**
     * @return Page
     */
    public function month(CarbonInterface $date): array
    {
        $report = $this->months->forMonth($date);
        $blocks = [
            ['heading' => __('settings.reports.weeks'), 'rows' => array_map(fn (WeekReport $week): array => [
                'label' => DateText::range($week->start, $week->end()),
                'value' => BanglaNumber::percent($week->ratio()),
                'ratio' => $week->ratio(),
            ], $report->weeks)],
            ['heading' => __('settings.reports.highlights'), 'rows' => array_values(array_filter([
                $this->scoreRow('consistent', $report->mostConsistent),
                $this->scoreRow('weakest', $report->weakest),
            ]))],
            ['heading' => __('settings.reports.streaks'), 'rows' => array_map(fn (ItemStreak $streak): array => [
                'label' => $streak->item->name,
                'value' => __('settings.reports.streak_days', ['days' => BanglaNumber::digits($streak->streak->current)]),
            ], $report->streaks)],
        ];

        return $this->page(
            __('settings.reports.month_heading', ['month' => DateText::month($report->month)]),
            __('settings.reports.score', ['fraction' => BanglaNumber::fraction($report->done, $report->due)])
                .' · '.__('settings.reports.full_days', ['days' => BanglaNumber::digits($report->fullDays)]),
            $report->ratio(),
            array_values(array_filter($blocks, fn (array $block): bool => $block['rows'] !== [])),
        );
    }

    /**
     * @return Row
     */
    private function weekRow(WeekRow $row): array
    {
        return [
            'label' => $row->item->name,
            'value' => BanglaNumber::fraction($row->done, $row->due),
            'cells' => array_values(array_map(fn (WeekCell $cell): string => $cell->value, $row->cells)),
        ];
    }

    /**
     * @return Row|null
     */
    private function scoreRow(string $text, ?ItemScore $score): ?array
    {
        return $score === null ? null : [
            'label' => __("settings.reports.{$text}", ['name' => $score->item->name]),
            'value' => BanglaNumber::percent($score->ratio()),
            'ratio' => $score->ratio(),
        ];
    }

    /**
     * @param  list<Block>  $blocks
     * @return Page
     */
    private function page(string $heading, string $summary, float $ratio, array $blocks): array
    {
        return [
            'app' => __('app.name'),
            'heading' => $heading,
            'summary' => $summary,
            'percent' => BanglaNumber::percent($ratio),
            'blocks' => $blocks,
            'footer' => __('app.name').' · '.DateText::long(CarbonImmutable::instance(Date::now())),
        ];
    }
}
