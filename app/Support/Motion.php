<?php

namespace App\Support;

/**
 * Animation durations from config/amal.php. With reduce_motion on, every
 * duration is 0 so changes apply instantly.
 */
final class Motion
{
    public static function reduced(): bool
    {
        return (bool) config('amal.motion.reduce_motion', false);
    }

    public static function ms(string $name): int
    {
        if (self::reduced()) {
            return 0;
        }

        $value = config("amal.motion.{$name}");

        return is_int($value) ? $value : 0;
    }
}
