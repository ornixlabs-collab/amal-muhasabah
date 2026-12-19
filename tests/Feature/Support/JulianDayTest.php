<?php

use App\Support\JulianDay;

it('matches ext-calendar gregoriantojd', function (int $month, int $day, int $year) {
    expect(JulianDay::fromGregorian($month, $day, $year))->toBe(gregoriantojd($month, $day, $year));
})->with([
    [12, 18, 2026], [1, 1, 2000], [2, 29, 2024], [3, 1, 1900], [10, 15, 1582], [12, 31, 2099], [7, 4, 1776], [1, 1, -1],
])->skip(fn (): bool => ! extension_loaded('calendar'), 'needs ext-calendar to compare');

it('knows the Julian Day of a known date', function () {
    expect(JulianDay::fromGregorian(1, 1, 2000))->toBe(2451545);
});
