<?php

namespace App\Services;

use App\Support\Prayer\PrayerDay;
use App\Support\Prayer\PrayerLocation;
use App\Support\Preferences;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTime;
use DateTimeZone;
use IslamicNetwork\PrayerTimes\PrayerTimes;

/**
 * Prayer times calculated on the device (islamic-network/prayer-times) for
 * the chosen location, method (default Karachi) and Asr school (default
 * Hanafi), as used in Bangladesh.
 */
class PrayerTimeService
{
    public const METHODS = ['KARACHI', 'MWL', 'ISNA', 'EGYPT', 'MAKKAH', 'GULF'];

    public const SCHOOLS = [PrayerTimes::SCHOOL_HANAFI, PrayerTimes::SCHOOL_STANDARD];

    private const LIBRARY_NAMES = [
        'fajr' => PrayerTimes::FAJR,
        'sunrise' => PrayerTimes::SUNRISE,
        'dhuhr' => PrayerTimes::ZHUHR,
        'asr' => PrayerTimes::ASR,
        'maghrib' => PrayerTimes::MAGHRIB,
        'isha' => PrayerTimes::ISHA,
    ];

    /** @var array<string, PrayerDay> */
    private array $memo = [];

    public static function method(): string
    {
        $method = Preferences::read('prayer_method', 'KARACHI');

        return in_array($method, self::METHODS, true) ? $method : 'KARACHI';
    }

    public static function school(): string
    {
        $school = Preferences::read('prayer_school', PrayerTimes::SCHOOL_HANAFI);

        return in_array($school, self::SCHOOLS, true) ? $school : PrayerTimes::SCHOOL_HANAFI;
    }

    public function forDate(CarbonInterface $date): PrayerDay
    {
        $location = PrayerLocation::current();
        $key = implode('|', [$date->toDateString(), $date->getTimezone()->getName(), self::method(), self::school(), $location['lat'], $location['lng']]);

        return $this->memo[$key] ??= $this->calculate(CarbonImmutable::parse($date->toDateString(), $date->getTimezone()), $location['lat'], $location['lng']);
    }

    /**
     * The next of the five prayers after $now (tomorrow's Fajr after Isha).
     *
     * @return array{name: string, at: CarbonImmutable}
     */
    public function next(CarbonImmutable $now): array
    {
        $today = $this->forDate($now);

        foreach (PrayerDay::PRAYERS as $name) {
            if ($today->at($name)->greaterThan($now)) {
                return ['name' => $name, 'at' => $today->at($name)];
            }
        }

        return ['name' => 'fajr', 'at' => $this->forDate($now->addDay())->at('fajr')];
    }

    /**
     * The prayer whose time it is now, or null between Sunrise and Dhuhr.
     */
    public function current(CarbonImmutable $now): ?string
    {
        $today = $this->forDate($now);

        if ($now->lessThan($today->at('fajr'))) {
            return 'isha';
        }

        $current = null;
        foreach (PrayerDay::PRAYERS as $name) {
            if ($today->at($name)->lessThanOrEqualTo($now)) {
                $current = $name;
            }
        }

        return $current === 'fajr' && $now->greaterThanOrEqualTo($today->at('sunrise')) ? null : $current;
    }

    private function calculate(CarbonImmutable $date, float $lat, float $lng): PrayerDay
    {
        $calculator = new PrayerTimes(self::method(), self::school());
        $raw = $calculator->getTimes(
            new DateTime($date->toDateString(), new DateTimeZone($date->getTimezone()->getName())),
            $lat,
            $lng,
            null,
            PrayerTimes::LATITUDE_ADJUSTMENT_METHOD_ANGLE,
            null,
            PrayerTimes::TIME_FORMAT_ISO8601,
        );

        $times = [];
        foreach (self::LIBRARY_NAMES as $name => $libraryName) {
            $times[$name] = CarbonImmutable::parse($raw[$libraryName])->setTimezone($date->getTimezone());
        }

        return new PrayerDay($date, $times, CarbonImmutable::parse($raw[PrayerTimes::LAST_THIRD])->setTimezone($date->getTimezone()));
    }
}
