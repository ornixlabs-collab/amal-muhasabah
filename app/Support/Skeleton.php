<?php

namespace App\Support;

/**
 * The loading skeleton's pulse: the whole skeleton breathes between full
 * and faint in one native loop, so it keeps moving without PHP. With reduce
 * motion it holds still at a soft opacity.
 */
final class Skeleton
{
    public const PULSE_MS = 900;

    public const FAINT = 0.45;

    public const STILL = 0.75;

    public static function opacity(): float
    {
        return Motion::reduced() ? self::STILL : self::FAINT;
    }

    public static function duration(): int
    {
        return Motion::reduced() ? 0 : self::PULSE_MS;
    }

    public static function loops(): bool
    {
        return ! Motion::reduced();
    }
}
