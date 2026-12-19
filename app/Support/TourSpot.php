<?php

namespace App\Support;

/**
 * Lights the tour's current spot on a real page: every other part of the
 * page blurs and dims, so the eye lands on what the card is talking about.
 * Without a tour (or with nothing singled out) the page is left as it is.
 */
final class TourSpot
{
    /** How much of a part that is not in the spot still shows. */
    public const DIM_OPACITY = 0.25;

    /** Blur radius (dp) for a part that is not in the spot. */
    public const BLUR = 5.0;

    /**
     * @param  array{spots: list<string>}|null  $tour
     */
    public static function isDimmed(?array $tour, string $spot): bool
    {
        return $tour !== null && $tour['spots'] !== [] && ! in_array($spot, $tour['spots'], true);
    }

    /**
     * @param  array{spots: list<string>}|null  $tour
     */
    public static function isLit(?array $tour, string $spot): bool
    {
        return $tour !== null && in_array($spot, $tour['spots'], true);
    }

    /**
     * The part's opacity: its own ($base, e.g. while it fades in) or, out of
     * the spot, a faint share of it.
     *
     * @param  array{spots: list<string>}|null  $tour
     */
    public static function opacity(?array $tour, string $spot, float $base = 1.0): float
    {
        return self::isDimmed($tour, $spot) ? round($base * self::DIM_OPACITY, 3) : $base;
    }

    /**
     * @param  array{spots: list<string>}|null  $tour
     */
    public static function blur(?array $tour, string $spot): float
    {
        return self::isDimmed($tour, $spot) ? self::BLUR : 0.0;
    }
}
