<?php

namespace App\Support\Prayer;

use App\Services\PrayerTimeService;
use App\Services\ProhibitedTimeService;
use Carbon\CarbonImmutable;

/**
 * The paths drawn in the Today sky, as places from 0 (the path's first point)
 * to 1 (its last). By day the sun travels from Fajr to Maghrib; Isha sits past
 * the end, on the horizon (place 2). By night the moon travels from Maghrib to
 * the next Fajr, past Isha and the start of the night's last third.
 */
final readonly class SkyArc
{
    /** The night's last third, when tahajjud is best. */
    private const LAST_THIRD = 2 / 3;

    /**
     * @param  array<string, float>  $day  marks on the day path, by name
     * @param  array<string, float>  $night  marks on the night path, by name
     * @param  ?float  $at  place of the sun (by day) or moon (by night); null on a past day
     * @param  list<array{0: float, 1: float, 2: bool}>  $blocked  prohibited stretches on the day path: from, to, active now
     * @param  ?string  $next  the next prayer, ringed on the path
     */
    private function __construct(
        public bool $isNight,
        public array $day,
        public array $night,
        public ?float $at,
        public array $blocked,
        public ?string $next,
    ) {}

    public static function now(CarbonImmutable $now, PrayerTimeService $service): self
    {
        $today = $service->forDate($now);
        $beforeFajr = $now->lessThan($today->at('fajr'));
        $evening = $beforeFajr ? $service->forDate($now->subDay()) : $today;
        $morning = $beforeFajr ? $today : $service->forDate($now->addDay());
        $day = self::dayMarks($today);
        $nightStart = $evening->at('maghrib');
        $nightEnd = $morning->at('fajr');
        $night = self::nightMarks($evening, $nightEnd);
        $isNight = ! ($now->greaterThanOrEqualTo($today->at('fajr')) && $now->lessThan($today->at('maghrib')));
        $at = $isNight
            ? self::share($nightStart, $nightEnd, $now)
            : self::share($today->at('fajr'), $today->at('maghrib'), $now);

        return new self($isNight, $day, $night, round($at, 4), self::blocked($today, $now), self::next($now, $today));
    }

    public static function pastDay(CarbonImmutable $date, PrayerTimeService $service): self
    {
        $day = $service->forDate($date);

        return new self(false, self::dayMarks($day), [], null, self::blocked($day, null), null);
    }

    /**
     * @return array<string, float>
     */
    private static function dayMarks(PrayerDay $day): array
    {
        $start = $day->at('fajr');
        $end = $day->at('maghrib');
        $marks = [];
        foreach (['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib'] as $name) {
            $marks[$name] = round(self::share($start, $end, $day->at($name)), 4);
        }

        return $marks + ['isha' => 2.0];
    }

    /**
     * @return array<string, float>
     */
    private static function nightMarks(PrayerDay $evening, CarbonImmutable $fajr): array
    {
        $start = $evening->at('maghrib');

        return [
            'maghrib' => 0.0,
            'isha' => round(self::share($start, $fajr, $evening->at('isha')), 4),
            'tahajjud' => round(self::LAST_THIRD, 4),
            'fajr' => 1.0,
        ];
    }

    /**
     * The strict prohibited windows (sunrise, zawal, sunset) on the day path.
     *
     * @return list<array{0: float, 1: float, 2: bool}>
     */
    private static function blocked(PrayerDay $day, ?CarbonImmutable $now): array
    {
        $start = $day->at('fajr');
        $end = $day->at('maghrib');
        $stretches = [];
        foreach (app(ProhibitedTimeService::class)->windows($day->at('fajr')) as $window) {
            if (! $window->isStrict()) {
                continue;
            }
            $stretches[] = [
                round(self::share($start, $end, $window->start), 4),
                round(self::share($start, $end, $window->end), 4),
                $now !== null && $window->covers($now),
            ];
        }

        return $stretches;
    }

    private static function next(CarbonImmutable $now, PrayerDay $today): string
    {
        foreach (['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'] as $name) {
            if ($now->lessThan($today->at($name))) {
                return $name;
            }
        }

        return 'fajr';
    }

    /** How far $moment lies from $from to $to, held to 0..1. */
    private static function share(CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $moment): float
    {
        $span = max(1, $from->diffInSeconds($to));

        return max(0.0, min(1.0, $from->diffInSeconds($moment, false) / $span));
    }

    /** The marks as the sky element reads them: "name:place,…". */
    public static function encode(array $marks): string
    {
        return implode(',', array_map(fn (string $name, float $place): string => $name.':'.$place, array_keys($marks), $marks));
    }

    /** The prohibited stretches as "from:to:active,…". */
    public function blockedEncoded(): string
    {
        return implode(',', array_map(fn (array $stretch): string => $stretch[0].':'.$stretch[1].':'.($stretch[2] ? 1 : 0), $this->blocked));
    }
}
