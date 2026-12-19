<?php

namespace App\Support;

/**
 * Entrance timing for a screen part that animates in once: the first frame
 * is drawn in its start pose, the next redraw moves it to its end pose and
 * the native side animates between them. A glow can linger a little longer.
 */
final class Reveal
{
    /** First frame in the start pose. */
    public const ENTER_MS = 120;

    /** How long an unlock glow stays before it fades. */
    public const GLOW_END_MS = 1_800;

    public static function isRevealed(?int $openedAtMs, int $nowMs): bool
    {
        return $openedAtMs === null || $nowMs - $openedAtMs >= self::ENTER_MS;
    }

    public static function isGlowing(?int $openedAtMs, int $nowMs): bool
    {
        return $openedAtMs !== null && self::isRevealed($openedAtMs, $nowMs) && $nowMs - $openedAtMs < self::GLOW_END_MS;
    }

    /** Whether the screen still needs redraws to finish its entrance. */
    public static function isRunning(?int $openedAtMs, int $nowMs, bool $withGlow = false): bool
    {
        if ($openedAtMs === null) {
            return false;
        }

        return $nowMs - $openedAtMs < ($withGlow ? self::GLOW_END_MS + self::ENTER_MS : self::ENTER_MS * 2);
    }
}
