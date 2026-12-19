<?php

namespace App\Support;

use Closure;

/**
 * Picks the timezone the whole app runs in: the phone's own zone when it
 * reports a valid one, otherwise Bangladesh time.
 *
 * The NativePHP runtime is persistent (Laravel boots once per process), so
 * the zone is re-checked on a short interval instead of only at boot: a
 * user who travels or changes zone gets the right "today" within a minute,
 * without paying for a Device.GetInfo bridge call on every interaction.
 */
final class AppTimezone
{
    public const FALLBACK = 'Asia/Dhaka';

    public const RECHECK_SECONDS = 60;

    private static ?int $lastCheckedAt = null;

    private static ?string $current = null;

    public static function resolve(?string $deviceTimezone): string
    {
        if ($deviceTimezone === null || $deviceTimezone === '') {
            return self::FALLBACK;
        }

        return in_array($deviceTimezone, timezone_identifiers_list(), true)
            ? $deviceTimezone
            : self::FALLBACK;
    }

    /**
     * Re-read the device zone if the recheck window has passed, then apply it
     * to PHP and to config('app.timezone'). Returns the zone in effect.
     *
     * @param  Closure(): ?string  $readDeviceTimezone
     */
    public static function refresh(Closure $readDeviceTimezone, ?int $now = null): string
    {
        $now ??= time();

        $isFresh = self::$current !== null
            && self::$lastCheckedAt !== null
            && $now - self::$lastCheckedAt < self::RECHECK_SECONDS;

        if (! $isFresh) {
            self::$current = self::resolve($readDeviceTimezone());
            self::$lastCheckedAt = $now;
        }

        // Applied even when the cached zone is fresh: a newly booted app
        // (or test) starts from config's default again.
        if (config('app.timezone') !== self::$current) {
            config(['app.timezone' => self::$current]);
        }
        if (date_default_timezone_get() !== self::$current) {
            date_default_timezone_set(self::$current);
        }

        return self::$current;
    }

    /**
     * Drop the cached zone so the next refresh asks the device again.
     */
    public static function forget(): void
    {
        self::$current = null;
        self::$lastCheckedAt = null;
    }
}
