<?php

use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\MonthReportService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    AmalItem::query()->delete();
    // Friday 25 December 2026. December's journal weeks start on 5, 12, 19 and 26.
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    $this->reports = app(MonthReportService::class);
});

function monthLogDone(AmalItem $item, array $dates): void
{
    foreach ($dates as $date) {
        DailyLog::factory()->for($item, 'item')->create(['date' => $date, 'done' => true]);
    }
}

it('scores each journal week that starts in the month', function () {
    $fajr = AmalItem::factory()->create(['category' => AmalCategory::FardSalah]);
    monthLogDone($fajr, ['2026-12-19', '2026-12-20', '2026-12-21']);

    $report = $this->reports->forMonth(CarbonImmutable::parse('2026-12-10'));

    expect($report->month->toDateString())->toBe('2026-12-01')
        ->and(array_map(fn ($week) => $week->start->toDateString(), $report->weeks))
        ->toBe(['2026-12-05', '2026-12-12', '2026-12-19', '2026-12-26'])
        ->and($report->weeks[2]->done)->toBe(3)
        ->and($report->weeks[2]->due)->toBe(7)
        ->and($report->weeks[3]->due)->toBe(0)
        ->and($report->done)->toBe(3)
        ->and($report->due)->toBe(21);
});

it('fills a category by week heatmap', function () {
    $fajr = AmalItem::factory()->create(['category' => AmalCategory::FardSalah]);
    $tilawah = AmalItem::factory()->create(['category' => AmalCategory::Quran]);
    monthLogDone($fajr, ['2026-12-19', '2026-12-20']);

    $report = $this->reports->forMonth(CarbonImmutable::parse('2026-12-01'));
    $rows = collect($report->heatmap)->keyBy(fn ($row) => $row->category->value);

    expect($rows->keys()->all())->toBe(['fard_salah', 'quran'])
        ->and($rows['fard_salah']->cells[2])->toEqualWithDelta(2 / 7, 0.0001)
        ->and($rows['quran']->cells[2])->toBe(0.0)
        ->and($rows['quran']->cells[3])->toBeNull();
});

it('picks the most consistent and the weakest amal', function () {
    $fajr = AmalItem::factory()->create();
    $witr = AmalItem::factory()->create();
    $duha = AmalItem::factory()->create();
    monthLogDone($fajr, ['2026-12-19', '2026-12-20', '2026-12-21', '2026-12-22']);
    monthLogDone($witr, ['2026-12-19', '2026-12-20']);

    $report = $this->reports->forMonth(CarbonImmutable::parse('2026-12-01'));

    expect($report->mostConsistent->item->is($fajr))->toBeTrue()
        ->and($report->mostConsistent->done)->toBe(4)
        ->and($report->weakest->item->is($duha))->toBeTrue();
});

it('counts full days and lists the longest running streaks', function () {
    $fajr = AmalItem::factory()->create();
    $witr = AmalItem::factory()->create();
    monthLogDone($fajr, ['2026-12-23', '2026-12-24', '2026-12-25']);
    monthLogDone($witr, ['2026-12-24']);

    $report = $this->reports->forMonth(CarbonImmutable::parse('2026-12-01'));

    expect($report->fullDays)->toBe(1)
        ->and($report->streaks)->toHaveCount(1)
        ->and($report->streaks[0]->item->is($fajr))->toBeTrue()
        ->and($report->streaks[0]->streak->current)->toBe(3);
});

it('has nothing to pick in a month with no due amal', function () {
    $report = $this->reports->forMonth(CarbonImmutable::parse('2027-01-01'));

    expect($report->hasStarted)->toBeFalse()
        ->and($report->mostConsistent)->toBeNull()
        ->and($report->weakest)->toBeNull()
        ->and($report->ratio())->toBe(0.0);
});

it('starts a month on its first day when that day is a Saturday', function () {
    $this->travelTo(CarbonImmutable::parse('2026-08-31 20:00', 'Asia/Dhaka'));
    AmalItem::factory()->create();

    $report = $this->reports->forMonth(CarbonImmutable::parse('2026-08-15'));

    expect(array_map(fn ($week) => $week->start->toDateString(), $report->weeks))
        ->toBe(['2026-08-01', '2026-08-08', '2026-08-15', '2026-08-22', '2026-08-29']);
});
