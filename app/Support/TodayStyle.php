<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Look of the Today page, chosen in Settings: the day's arc with its sun and
 * moon (default), a timeline from Fajr to Isha, or the star of light.
 */
final class TodayStyle
{
    public const ARC = 'arc';

    public const TIMELINE = 'timeline';

    public const STAR = 'star';

    public const SUPPORTED = [self::ARC, self::TIMELINE, self::STAR];

    public const SETTING = 'today_style';

    public static function current(): string
    {
        return self::resolve(Preferences::read(self::SETTING, self::ARC));
    }

    public static function set(string $style): void
    {
        Setting::put(self::SETTING, self::resolve($style));
    }

    /** The arc and the timeline start with a dark header up to the screen's edge. */
    public static function hasDarkTop(string $style): bool
    {
        return $style !== self::STAR;
    }

    private static function resolve(mixed $style): string
    {
        return in_array($style, self::SUPPORTED, true) ? $style : self::ARC;
    }
}
