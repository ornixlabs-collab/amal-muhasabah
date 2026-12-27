<?php

namespace App\Support;

/**
 * How a screen's content arrives after its skeleton: the first frame draws
 * it faint and a little low, much like the skeleton it replaces, and the
 * next redraw lets it rise and brighten into place natively. Later cards
 * take a little longer, so the screen fills in top to bottom instead of
 * flashing in at once.
 */
final class Entrance
{
    /** First frame: about the skeleton's own faintness. */
    public const START_OPACITY = 0.3;

    /** First frame: this many dp below the resting place. */
    public const START_SHIFT = 10;

    /** How soon the settling redraw may come. */
    public const ENTER_MS = 50;

    /** Settle time of the first card. */
    public const BASE_MS = 280;

    /** Extra settle time per card further down. */
    public const STAGGER_MS = 70;

    /** Cards past this many settle together. */
    public const MAX_STEPS = 5;

    public static function isEntering(?int $shownAtMs, int $nowMs): bool
    {
        if ($shownAtMs === null || Motion::reduced()) {
            return false;
        }

        return $nowMs - $shownAtMs < self::ENTER_MS;
    }

    public static function opacity(bool $entering): float
    {
        return $entering ? self::START_OPACITY : 1.0;
    }

    public static function shift(bool $entering): int
    {
        return $entering ? self::START_SHIFT : 0;
    }

    /**
     * @param  int  $step  position of the card from the top, 0 first
     */
    public static function ms(int $step): int
    {
        if (Motion::reduced()) {
            return 0;
        }

        return self::BASE_MS + self::STAGGER_MS * min(max($step, 0), self::MAX_STEPS);
    }
}
