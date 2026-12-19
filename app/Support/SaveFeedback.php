<?php

namespace App\Support;

/**
 * Timing of the in-app "saved" confirmation: the save button turns gold and
 * a ribbon slides in at the top, then both ease away. The phase follows from
 * the time since saving, so a screen only has to remember when it saved.
 */
final class SaveFeedback
{
    public const HIDDEN = 'hidden';

    public const ENTERING = 'entering';

    public const SHOWN = 'shown';

    public const LEAVING = 'leaving';

    /** First frame drawn invisible, so the next one can fade and slide in. */
    public const ENTER_MS = 120;

    /** When the confirmation starts to leave. */
    public const LEAVE_AT_MS = 2_800;

    /** Gone. */
    public const END_MS = 3_300;

    /**
     * How far, in dp, the progress bar slides left while the ribbon stays.
     * A little wider than a phone's ribbon track, so it empties just as the
     * ribbon starts to leave.
     */
    public const BAR_TRAVEL_DP = 360;

    /** Redraw cadence while the confirmation is on screen. */
    public const POLL_MS = 250; // keep in step with native:poll in save-ribbon.blade.php

    public static function phase(?int $savedAtMs, int $nowMs): string
    {
        if ($savedAtMs === null) {
            return self::HIDDEN;
        }

        $elapsed = $nowMs - $savedAtMs;

        return match (true) {
            $elapsed < 0, $elapsed >= self::END_MS => self::HIDDEN,
            $elapsed < self::ENTER_MS => self::ENTERING,
            $elapsed < self::LEAVE_AT_MS => self::SHOWN,
            default => self::LEAVING,
        };
    }

    /** The ribbon is drawn (and polling) in every phase but hidden. */
    public static function isVisible(string $phase): bool
    {
        return $phase !== self::HIDDEN;
    }

    /** The button shows "saved" until the confirmation starts to leave. */
    public static function isConfirming(string $phase): bool
    {
        return $phase === self::ENTERING || $phase === self::SHOWN;
    }
}
