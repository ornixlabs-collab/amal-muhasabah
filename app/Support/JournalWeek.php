<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The journal week (Saturday to Friday by default, see config/amal.php).
 */
final class JournalWeek
{
    public static function startOf(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString())
            ->startOfWeek((int) config('amal.week_starts_on'));
    }

    public static function endOf(CarbonInterface $date): CarbonImmutable
    {
        return self::startOf($date)->addDays(6);
    }
}
