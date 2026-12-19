<?php

use App\Models\Setting;
use App\Services\HijriCalendar;
use App\Services\PrayerTimeService;
use App\Support\Prayer\PrayerLocation;
use Carbon\CarbonImmutable;

function dhakaTime(string $time): CarbonImmutable
{
    return CarbonImmutable::parse($time, 'Asia/Dhaka');
}

it('calculates Dhaka times with the Karachi method and Hanafi Asr by default', function () {
    $day = app(PrayerTimeService::class)->forDate(dhakaTime('2026-12-18'));

    expect($day->at('fajr')->format('H:i'))->toBe('05:14')
        ->and($day->at('dhuhr')->format('H:i'))->toBe('11:55')
        ->and($day->at('asr')->format('H:i'))->toBe('15:39')
        ->and($day->at('maghrib')->format('H:i'))->toBe('17:15')
        ->and($day->at('isha')->format('H:i'))->toBe('18:36')
        ->and($day->lastThird->format('Y-m-d H:i'))->toBe('2026-12-19 02:08');
});

it('moves Asr earlier with the standard school', function () {
    Setting::put('prayer_school', 'STANDARD');

    expect(app(PrayerTimeService::class)->forDate(dhakaTime('2026-12-18'))->at('asr')->format('H:i'))->toBe('14:55');
});

it('falls back to Karachi for an unknown method', function () {
    Setting::put('prayer_method', 'NOPE');

    expect(PrayerTimeService::method())->toBe('KARACHI');
});

it('uses the chosen district', function () {
    PrayerLocation::setDistrict('sylhet');

    $sylhet = app(PrayerTimeService::class)->forDate(dhakaTime('2026-12-18'))->at('maghrib');

    expect($sylhet->format('H:i'))->not->toBe('17:15')
        ->and(PrayerLocation::label())->toBe('সিলেট');
});

it('ignores an unknown district and impossible coordinates', function () {
    PrayerLocation::setDistrict('atlantis');
    PrayerLocation::setCoordinates(200, 10);

    expect(PrayerLocation::current()['district'])->toBe('dhaka');
});

it('keeps a GPS fix', function () {
    PrayerLocation::setCoordinates(22.35694, 91.78321);

    expect(PrayerLocation::current())->toMatchArray(['source' => 'gps', 'lat' => 22.3569, 'lng' => 91.7832])
        ->and(PrayerLocation::label())->toBe('চট্টগ্রাম (জিপিএস)');
});

it('names the district nearest to a GPS fix, or shows the coordinates far from all', function (float $lat, float $lng, string $label) {
    PrayerLocation::setCoordinates($lat, $lng);

    expect(PrayerLocation::label())->toBe($label);
})->with([
    'Mirpur' => [23.8069, 90.3687, 'ঢাকা (জিপিএস)'],
    'Tongi, towards Gazipur' => [23.95, 90.41, 'গাজীপুর (জিপিএস)'],
    'Makkah' => [21.4225, 39.8262, '২১.৪২, ৩৯.৮৩ (জিপিএস)'],
]);

it('finds the next prayer, rolling over to tomorrow after Isha', function () {
    $service = app(PrayerTimeService::class);

    expect($service->next(dhakaTime('2026-12-18 12:00')))->toMatchArray(['name' => 'asr'])
        ->and($service->next(dhakaTime('2026-12-18 20:00'))['name'])->toBe('fajr')
        ->and($service->next(dhakaTime('2026-12-18 20:00'))['at']->toDateString())->toBe('2026-12-19');
});

it('knows the current prayer, with none between sunrise and Dhuhr', function () {
    $service = app(PrayerTimeService::class);

    expect($service->current(dhakaTime('2026-12-18 05:30')))->toBe('fajr')
        ->and($service->current(dhakaTime('2026-12-18 09:00')))->toBeNull()
        ->and($service->current(dhakaTime('2026-12-18 16:00')))->toBe('asr')
        ->and($service->current(dhakaTime('2026-12-18 03:00')))->toBe('isha');
});

it('gives the Umm al-Qura Hijri date in Bengali', function () {
    $hijri = app(HijriCalendar::class)->forDate(dhakaTime('2026-12-18'));

    expect($hijri->label())->toBe('৯ রজব ১৪৪৮ হিজরি')
        ->and($hijri->isWhiteDay())->toBeFalse();
});

it('shifts the Hijri date by the saved adjustment, at most two days', function () {
    Setting::put('hijri_adjust', 5);

    expect(app(HijriCalendar::class)->forDate(dhakaTime('2026-12-18'))->day)->toBe(11);
});

it('marks the white days', function () {
    expect(app(HijriCalendar::class)->forDate(dhakaTime('2026-12-22'))->isWhiteDay())->toBeTrue();
});
