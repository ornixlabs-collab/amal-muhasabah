<?php

namespace App\Enums;

/**
 * What one day of one amal shows in the weekly grid.
 */
enum WeekCell: string
{
    /** Done on this day. */
    case Done = 'done';

    /** A weekly amal already done on another day of this week. */
    case Covered = 'covered';

    /** Due on this day (today or earlier) and not done. */
    case Missed = 'missed';

    /** A weekly amal not done yet this week: any day may take it. */
    case Open = 'open';

    /** Not scheduled on this day. */
    case Off = 'off';

    /** After today. */
    case Future = 'future';

    public function isTappable(): bool
    {
        return in_array($this, [self::Done, self::Covered, self::Missed, self::Open], true);
    }
}
