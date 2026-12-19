<?php

use App\Services\PrayerTimeService;
use App\Support\Prayer\SkyArc;
use Carbon\CarbonImmutable;

function skyAt(CarbonImmutable $now): SkyArc
{
    return SkyArc::now($now, app(PrayerTimeService::class));
}

beforeEach(function () {
    $this->day = CarbonImmutable::parse('2026-12-22', 'Asia/Dhaka');
    $this->times = app(PrayerTimeService::class)->forDate($this->day);
});

it('puts the sun on each prayer at its time', function (string $prayer, float $place) {
    $sky = skyAt($this->times->at($prayer));

    expect($sky->isNight)->toBeFalse()->and($sky->at)->toBe($place);
})->with([['fajr', 0.06], ['dhuhr', 0.28], ['asr', 0.5]]);

it('brings the moon out at maghrib and puts it on isha', function () {
    expect(skyAt($this->times->at('maghrib')))->isNight->toBeTrue()->at->toBe(0.06)
        ->and(skyAt($this->times->at('isha')))->isNight->toBeTrue()->at->toBe(0.28);
});

it('carries the moon over midnight to fajr', function () {
    $before = skyAt($this->day->setTime(23, 50));
    $after = skyAt($this->day->addDay()->setTime(0, 10));
    $dawn = skyAt(app(PrayerTimeService::class)->forDate($this->day->addDay())->at('fajr')->subMinute());

    expect($after->isNight)->toBeTrue()
        ->and($after->at)->toBeGreaterThan($before->at)
        ->and($after->at - $before->at)->toBeLessThan(0.05)
        ->and($dawn->at)->toBeGreaterThan(0.93);
});

it('only moves forward through the day', function () {
    $places = array_map(
        fn (int $minutes): float => skyAt($this->times->at('fajr')->addMinutes($minutes))->at,
        range(0, 600, 20),
    );
    $sorted = $places;
    sort($sorted);

    expect($places)->toBe($sorted);
});
