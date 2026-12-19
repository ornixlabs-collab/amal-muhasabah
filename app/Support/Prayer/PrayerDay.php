<?php

namespace App\Support\Prayer;

use Carbon\CarbonImmutable;

/**
 * One day's prayer times, in the app timezone.
 */
final readonly class PrayerDay
{
    public const PRAYERS = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'];

    /**
     * @param  array<string, CarbonImmutable>  $times  the five prayers plus sunrise
     * @param  CarbonImmutable  $lastThird  start of the last third of the night that follows this day
     */
    public function __construct(
        public CarbonImmutable $date,
        public array $times,
        public CarbonImmutable $lastThird,
    ) {}

    public function at(string $name): CarbonImmutable
    {
        return $this->times[$name];
    }
}
