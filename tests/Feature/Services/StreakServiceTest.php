<?php

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Services\StreakService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    AmalItem::query()->delete();
    $this->travelTo(CarbonImmutable::parse('2026-12-25 20:00', 'Asia/Dhaka'));
    $this->streaks = app(StreakService::class);
});

function doneOn(AmalItem $item, array $dates, array $attributes = ['done' => true]): void
{
    foreach ($dates as $date) {
        DailyLog::factory()->for($item, 'item')->create(['date' => $date, ...$attributes]);
    }
}

it('counts the days in a row that end today', function () {
    $fajr = AmalItem::factory()->create();
    doneOn($fajr, ['2026-12-23', '2026-12-24', '2026-12-25']);

    $streak = $this->streaks->forItem($fajr);

    expect($streak->current)->toBe(3)->and($streak->best)->toBe(3);
});

it('keeps the streak alive while today is still open', function () {
    $fajr = AmalItem::factory()->create();
    doneOn($fajr, ['2026-12-22', '2026-12-23', '2026-12-24']);

    expect($this->streaks->forItem($fajr)->current)->toBe(3);
});

it('breaks on a missed day but remembers the best run', function () {
    $fajr = AmalItem::factory()->create();
    doneOn($fajr, ['2026-12-10', '2026-12-11', '2026-12-12', '2026-12-13', '2026-12-24', '2026-12-25']);

    $streak = $this->streaks->forItem($fajr);

    expect($streak->current)->toBe(2)->and($streak->best)->toBe(4);
});

it('steps over days the amal is not scheduled', function () {
    // Monday and Thursday fasts: Thu 17, Mon 21, Thu 24 in a row.
    $fast = AmalItem::factory()->onDays([1, 4])->create();
    doneOn($fast, ['2026-12-17', '2026-12-21', '2026-12-24']);

    expect($this->streaks->forItem($fast)->current)->toBe(3);
});

it('counts a counter day only when its target is reached', function () {
    $istighfar = AmalItem::factory()->counter(100)->create();
    doneOn($istighfar, ['2026-12-24'], ['count' => 100]);
    doneOn($istighfar, ['2026-12-25'], ['count' => 40]);

    expect($this->streaks->forItem($istighfar)->current)->toBe(1);
});

it('gives weekly amal no daily streak', function () {
    $weekly = AmalItem::factory()->weekly()->create();
    doneOn($weekly, ['2026-12-24', '2026-12-25']);

    $streak = $this->streaks->forItem($weekly);

    expect($streak->current)->toBe(0)->and($streak->best)->toBe(0);
});

it('finds the longest run of days on which every given amal was done', function () {
    $morning = AmalItem::factory()->create();
    $evening = AmalItem::factory()->create();
    doneOn($morning, ['2026-12-20', '2026-12-21', '2026-12-22', '2026-12-23']);
    doneOn($evening, ['2026-12-21', '2026-12-22', '2026-12-23', '2026-12-25']);

    expect($this->streaks->longestJointRun(collect([$morning, $evening])))->toBe(3)
        ->and($this->streaks->longestJointRun(collect()))->toBe(0);
});

it('keeps a scheduled-days streak on a day the amal is not scheduled', function () {
    // Friday 25th is not a fasting day; Monday 21 and Thursday 24 were kept.
    $fast = AmalItem::factory()->onDays([1, 4])->create();
    doneOn($fast, ['2026-12-21', '2026-12-24']);

    expect($this->streaks->forItem($fast)->current)->toBe(2);
});

it('ignores logs that were not done', function () {
    $fajr = AmalItem::factory()->create();
    doneOn($fajr, ['2026-12-24'], ['done' => false]);
    doneOn($fajr, ['2026-12-25']);

    expect($this->streaks->forItem($fajr)->best)->toBe(1);
});
