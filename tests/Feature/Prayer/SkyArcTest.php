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

it('starts the day path at fajr and ends it at maghrib, with isha on the horizon', function () {
    $sky = skyAt($this->times->at('dhuhr'));

    expect($sky->isNight)->toBeFalse()
        ->and($sky->day['fajr'])->toBe(0.0)
        ->and($sky->day['maghrib'])->toBe(1.0)
        ->and($sky->day['isha'])->toBe(2.0)
        ->and($sky->day['sunrise'])->toBeGreaterThan(0.0)->toBeLessThan($sky->day['dhuhr'])
        ->and($sky->day['dhuhr'])->toBeLessThan($sky->day['asr']);
});

it('puts the sun on each prayer of the day path at its time', function (string $prayer) {
    $sky = skyAt($this->times->at($prayer));

    expect($sky->isNight)->toBeFalse()->and($sky->at)->toBe($sky->day[$prayer]);
})->with(['fajr', 'dhuhr', 'asr']);

it('switches to the night path at maghrib, with the moon at its start', function () {
    $sky = skyAt($this->times->at('maghrib'));

    expect($sky->isNight)->toBeTrue()
        ->and($sky->at)->toBe(0.0)
        ->and($sky->night['maghrib'])->toBe(0.0)
        ->and($sky->night['fajr'])->toBe(1.0)
        ->and($sky->night['isha'])->toBeGreaterThan(0.0)->toBeLessThan($sky->night['tahajjud']);
});

it('marks the last third of the night for tahajjud', function () {
    expect(skyAt($this->times->at('isha'))->night['tahajjud'])->toEqualWithDelta(2 / 3, 0.001);
});

it('carries the moon over midnight to fajr', function () {
    $before = skyAt($this->day->setTime(23, 50));
    $after = skyAt($this->day->addDay()->setTime(0, 10));
    $dawn = skyAt(app(PrayerTimeService::class)->forDate($this->day->addDay())->at('fajr')->subMinute());

    expect($after->isNight)->toBeTrue()
        ->and($after->at)->toBeGreaterThan($before->at)
        ->and($after->at - $before->at)->toBeLessThan(0.05)
        ->and($dawn->at)->toBeGreaterThan(0.99);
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

it('lights the prohibited stretch the sun is in', function () {
    $sky = skyAt($this->times->at('sunrise')->addMinutes(5));
    $active = array_values(array_filter($sky->blocked, fn (array $stretch): bool => $stretch[2]));

    expect($sky->blocked)->toHaveCount(3)
        ->and($active)->toHaveCount(1)
        ->and($active[0][0])->toBe($sky->day['sunrise']);
});

it('names the next prayer', function () {
    expect(skyAt($this->times->at('dhuhr')->addMinute())->next)->toBe('asr')
        ->and(skyAt($this->times->at('isha')->addMinute())->next)->toBe('fajr');
});

it('shows a lit day path with no sun on a past day', function () {
    $sky = SkyArc::pastDay($this->day, app(PrayerTimeService::class));

    expect($sky->isNight)->toBeFalse()->and($sky->at)->toBeNull()->and($sky->night)->toBe([]);
});

it('encodes marks and stretches for the sky element', function () {
    $sky = skyAt($this->times->at('sunrise')->addMinutes(5));

    expect(SkyArc::encode(['fajr' => 0.0, 'isha' => 2.0]))->toBe('fajr:0,isha:2')
        ->and($sky->blockedEncoded())->toContain(':1');
});
