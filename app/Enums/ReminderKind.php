<?php

namespace App\Enums;

/**
 * What a reminder is for. Decides when it rings, which amal its
 * "done" button ticks, and which Android channel it uses.
 */
enum ReminderKind: string
{
    case Prayer = 'prayer';
    case Tahajjud = 'tahajjud';
    case MorningAdhkar = 'morning_adhkar';
    case EveningAdhkar = 'evening_adhkar';
    case Bedtime = 'bedtime';
    case NightlyMuhasabah = 'nightly_muhasabah';
    case WeeklyMuhasabah = 'weekly_muhasabah';
    case SunnahFast = 'sunnah_fast';
    case WhiteDays = 'white_days';
    case JumuahSunnah = 'jumuah_sunnah';
    case Custom = 'custom';

    /** Key of the default amal its "done" button ticks, if any. */
    public function amalKey(): ?string
    {
        return match ($this) {
            self::Tahajjud => 'tahajjud',
            self::MorningAdhkar => 'morning_adhkar',
            self::EveningAdhkar => 'evening_adhkar',
            self::Bedtime => 'bedtime_amal',
            default => null,
        };
    }

    /** The Tahajjud alarm rings like an alarm clock; the rest are notifications. */
    public function channel(): string
    {
        return match ($this) {
            self::Prayer => 'prayer',
            self::Tahajjud => 'alarm',
            default => 'reminder',
        };
    }

    /** Can it be moved to a clock time of the user's choice? */
    public function hasClockTime(): bool
    {
        return in_array($this, [self::Tahajjud, self::Bedtime, self::NightlyMuhasabah, self::WeeklyMuhasabah, self::SunnahFast, self::WhiteDays, self::JumuahSunnah, self::Custom], true);
    }
}
