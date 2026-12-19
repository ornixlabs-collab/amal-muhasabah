<?php

namespace App\Support\Prayer;

use App\Services\PrayerTimeService;
use Carbon\CarbonImmutable;

/**
 * Where the sun or moon stands on the arc of the Today page (0 = left end,
 * 1 = right end). From Fajr to Maghrib the sun passes the five prayers; from
 * Maghrib to the next Fajr the moon passes Maghrib, Isha and Fajr.
 */
final readonly class SkyArc
{
    private const DAY = ['fajr' => 0.06, 'dhuhr' => 0.28, 'asr' => 0.5, 'maghrib' => 0.72, 'isha' => 0.94];

    private const NIGHT = ['maghrib' => 0.06, 'isha' => 0.28, 'fajr' => 0.94];

    /**
     * @param  list<float>  $nodes  places of the prayers
     * @param  ?float  $at  place of the sun or moon; null on a past day
     */
    private function __construct(
        public bool $isNight,
        public array $nodes,
        public ?float $at,
    ) {}

    public static function now(CarbonImmutable $now, PrayerTimeService $service): self
    {
        $today = $service->forDate($now);

        if ($now->greaterThanOrEqualTo($today->at('fajr')) && $now->lessThan($today->at('maghrib'))) {
            return new self(false, array_values(self::DAY), self::place($now, self::DAY, $today->times));
        }

        $beforeFajr = $now->lessThan($today->at('fajr'));
        $evening = $beforeFajr ? $service->forDate($now->subDay()) : $today;
        $morning = $beforeFajr ? $today : $service->forDate($now->addDay());

        return new self(true, array_values(self::NIGHT), self::place($now, self::NIGHT, [
            'maghrib' => $evening->at('maghrib'),
            'isha' => $evening->at('isha'),
            'fajr' => $morning->at('fajr'),
        ]));
    }

    public static function pastDay(): self
    {
        return new self(false, array_values(self::DAY), null);
    }

    /**
     * Between two prayers, as far along as the time between them has passed.
     *
     * @param  array<string, float>  $places
     * @param  array<string, CarbonImmutable>  $times
     */
    private static function place(CarbonImmutable $now, array $places, array $times): float
    {
        $names = array_keys($places);

        foreach (array_slice($names, 1) as $index => $name) {
            if ($now->lessThan($times[$name])) {
                $from = $names[$index];
                $share = $times[$from]->diffInSeconds($now) / max(1, $times[$from]->diffInSeconds($times[$name]));

                return round($places[$from] + ($places[$name] - $places[$from]) * $share, 3);
            }
        }

        return $places[end($names)];
    }
}
