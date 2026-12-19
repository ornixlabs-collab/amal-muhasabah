<?php

namespace App\Support;

/**
 * Julian Day Number for a Gregorian date — the same result as PHP's
 * gregoriantojd(), which needs ext-calendar. The phone's PHP build ships
 * without that extension, and the prayer-times library calls it.
 */
final class JulianDay
{
    public static function fromGregorian(int $month, int $day, int $year): int
    {
        if ($year === 0 || $month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return 0;
        }

        // Astronomical year numbering: 1 BC is year 0.
        $year = $year < 0 ? $year + 1 : $year;

        $shift = intdiv(14 - $month, 12);
        $years = $year + 4800 - $shift;
        $months = $month + 12 * $shift - 3;

        return $day
            + intdiv(153 * $months + 2, 5)
            + 365 * $years
            + intdiv($years, 4)
            - intdiv($years, 100)
            + intdiv($years, 400)
            - 32045;
    }
}
