<?php

namespace App\Services;

use App\Support\Prayer\HijriDate;
use App\Support\Preferences;
use Carbon\CarbonInterface;
use IslamicNetwork\Calendar\Models\Astronomical\UmmAlQura;

/**
 * Offline Hijri dates from the Umm al-Qura tables, shifted by the user's
 * ±day adjustment (local moon sighting often differs by a day).
 */
class HijriCalendar
{
    public const MAX_ADJUSTMENT = 2;

    /** @var array<string, HijriDate> */
    private array $memo = [];

    public function forDate(CarbonInterface $date): HijriDate
    {
        $shifted = $date->copy()->startOfDay()->addDays(self::adjustment());
        $key = $shifted->toDateString();

        return $this->memo[$key] ??= $this->convert($shifted);
    }

    public static function adjustment(): int
    {
        $value = (int) Preferences::read('hijri_adjust', 0);

        return max(-self::MAX_ADJUSTMENT, min(self::MAX_ADJUSTMENT, $value));
    }

    private function convert(CarbonInterface $date): HijriDate
    {
        $hijri = (new UmmAlQura)->gToH($date->format('d-m-Y'));

        return new HijriDate($hijri->day->number, $hijri->month->number, $hijri->year);
    }
}
