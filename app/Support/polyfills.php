<?php

use App\Support\JulianDay;

/*
 * The on-device PHP runtime has no ext-calendar; islamic-network/prayer-times
 * calls gregoriantojd() unqualified, so a global fallback is enough.
 */
if (! function_exists('gregoriantojd')) {
    function gregoriantojd(int $month, int $day, int $year): int
    {
        return JulianDay::fromGregorian($month, $day, $year);
    }
}
