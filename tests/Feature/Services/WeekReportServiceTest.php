<?php

use App\Data\WeekReport;
use App\Enums\AmalCategory;
use App\Enums\WeekCell;
use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\WeekReportService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    AmalItem::query()->delete();
    // Tuesday; the journal week runs Sat 2026-12-19 to Fri 2026-12-25.
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'Asia/Dhaka'));
    $this->reports = app(WeekReportService::class);
});

function logDone(AmalItem $item, string $date, int $count = 0): void
{
    DailyLog::factory()->for($item, 'item')->create(['date' => $date, 'done' => true, 'count' => $count]);
}

/**
 * @return array<string, WeekCell>
 */
function cellsOf(WeekReport $report, AmalItem $item): array
{
    foreach ($report->sections as $section) {
        foreach ($section->rows as $row) {
            if ($row->item->id === $item->id) {
                return $row->cells;
            }
        }
    }

    throw new RuntimeException("Row for {$item->name} not found.");
}

it('lays out saturday to friday with today marked', function () {
    $report = $this->reports->forWeek(CarbonImmutable::parse('2026-12-24'));

    expect(array_map(fn ($day) => $day->date->toDateString(), $report->days))
        ->toBe(['2026-12-19', '2026-12-20', '2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24', '2026-12-25'])
        ->and($report->days[3]->isToday)->toBeTrue()
        ->and($report->days[4]->isFuture)->toBeTrue();
});

it('marks done, missed and future cells for a daily amal', function () {
    $fajr = AmalItem::factory()->create(['name' => 'ফজর']);
    logDone($fajr, '2026-12-19');
    logDone($fajr, '2026-12-21');

    $cells = cellsOf($this->reports->forWeek(CarbonImmutable::parse('2026-12-22')), $fajr);

    expect(array_values($cells))->toBe([
        WeekCell::Done, WeekCell::Missed, WeekCell::Done, WeekCell::Missed,
        WeekCell::Future, WeekCell::Future, WeekCell::Future,
    ]);
});

it('marks days an amal is not scheduled as off', function () {
    $fast = AmalItem::factory()->onDays([1, 4])->create(['name' => 'নফল রোজা']);

    $cells = cellsOf($this->reports->forWeek(CarbonImmutable::parse('2026-12-22')), $fast);

    expect($cells['2026-12-19'])->toBe(WeekCell::Off)
        ->and($cells['2026-12-21'])->toBe(WeekCell::Missed)
        ->and($cells['2026-12-24'])->toBe(WeekCell::Future);
});

it('shows a weekly amal as open until done, then covered on the other days', function () {
    $sadaqah = AmalItem::factory()->weekly()->create(['name' => 'সদকা']);

    $before = cellsOf($this->reports->forWeek(CarbonImmutable::parse('2026-12-22')), $sadaqah);
    logDone($sadaqah, '2026-12-20');
    $after = cellsOf($this->reports->forWeek(CarbonImmutable::parse('2026-12-22')), $sadaqah);

    expect($before['2026-12-19'])->toBe(WeekCell::Open)
        ->and($after['2026-12-20'])->toBe(WeekCell::Done)
        ->and($after['2026-12-19'])->toBe(WeekCell::Covered)
        ->and($after['2026-12-22'])->toBe(WeekCell::Covered)
        ->and($after['2026-12-23'])->toBe(WeekCell::Future);
});

it('totals rows over the days that have come so far', function () {
    $fajr = AmalItem::factory()->create(['name' => 'ফজর', 'category' => AmalCategory::FardSalah]);
    $sadaqah = AmalItem::factory()->weekly()->create(['name' => 'সদকা', 'category' => AmalCategory::IlmHuquq]);
    logDone($fajr, '2026-12-19');
    logDone($fajr, '2026-12-21');
    logDone($sadaqah, '2026-12-20');

    $report = $this->reports->forWeek(CarbonImmutable::parse('2026-12-22'));
    $rows = collect($report->sections)->flatMap(fn ($section) => $section->rows)->keyBy(fn ($row) => $row->item->name);

    expect($rows['ফজর']->done)->toBe(2)
        ->and($rows['ফজর']->due)->toBe(4)
        ->and($rows['সদকা']->done)->toBe(1)
        ->and($rows['সদকা']->due)->toBe(1)
        ->and($report->done)->toBe(3)
        ->and($report->due)->toBe(5)
        ->and($report->ratio())->toBe(0.6);
});

it('scores each past day exactly like the today screen does', function () {
    $fajr = AmalItem::factory()->create(['name' => 'ফজর']);
    AmalItem::factory()->create(['name' => 'যোহর']);
    logDone($fajr, '2026-12-19');

    $report = $this->reports->forWeek(CarbonImmutable::parse('2026-12-22'));

    expect($report->days[0]->progress->done)->toBe(1)
        ->and($report->days[0]->progress->total)->toBe(2)
        ->and($report->days[6]->progress)->toBeNull();
});

it('names the best day of the week so far', function () {
    $fajr = AmalItem::factory()->create(['name' => 'ফজর']);
    AmalItem::factory()->create(['name' => 'যোহর']);
    logDone($fajr, '2026-12-20');

    $report = $this->reports->forWeek(CarbonImmutable::parse('2026-12-22'));

    expect($report->bestDay()?->date->toDateString())->toBe('2026-12-20');
});

it('counts a whole past week', function () {
    $fajr = AmalItem::factory()->create(['name' => 'ফজর']);
    logDone($fajr, '2026-12-14');

    $report = $this->reports->forWeek(CarbonImmutable::parse('2026-12-15'));

    expect($report->due)->toBe(7)
        ->and($report->done)->toBe(1)
        ->and($report->isCurrentWeek)->toBeFalse();
});

it('reports nothing done and nothing due for a future week', function () {
    AmalItem::factory()->create();

    $report = $this->reports->forWeek(CarbonImmutable::parse('2026-12-30'));

    expect($report->due)->toBe(0)->and($report->ratio())->toBe(0.0);
});

it('runs a fixed number of queries no matter how many amal there are', function () {
    AmalItem::factory()->count(25)->create();
    DB::enableQueryLog();

    $this->reports->forWeek(CarbonImmutable::parse('2026-12-22'));

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(3);
});
