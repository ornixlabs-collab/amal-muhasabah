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

    /** First frame after a day change: this many dp to the side it comes from. */
    public const SLIDE = 36;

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

    /**
     * @param  ?string  $slideFrom  left or right when a new day slides in; it then comes in sideways, not from below
     */
    public static function shift(bool $entering, ?string $slideFrom = null): int
    {
        return $entering && $slideFrom === null ? self::START_SHIFT : 0;
    }

    /**
     * Sideways start of a new day's content: from the left for an earlier day,
     * from the right for a later one.
     */
    public static function slide(bool $entering, ?string $slideFrom): int
    {
        if (! $entering || $slideFrom === null) {
            return 0;
        }

        return $slideFrom === 'left' ? -self::SLIDE : self::SLIDE;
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
