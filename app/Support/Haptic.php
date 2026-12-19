<?php

namespace App\Support;

use Amal\SoftHaptics\Facades\SoftHaptics;

/**
 * The app's touch feedback, kept gentle: short soft ticks instead of the
 * long default buzz (see packages/amal/soft-haptics).
 */
final class Haptic
{
    /** An amal marked done. */
    public static function tick(): void
    {
        self::play('tick');
    }

    /** A small choice or a tasbih bead. */
    public static function select(): void
    {
        self::play('select');
    }

    /** Something saved. */
    public static function success(): void
    {
        self::play('success');
    }

    /** The whole day completed. */
    public static function celebrate(): void
    {
        self::play('celebrate');
    }

    /** Silent when the user turned haptics off in Settings. */
    private static function play(string $style): void
    {
        if (Preferences::flag('haptics')) {
            SoftHaptics::play($style);
        }
    }
}
