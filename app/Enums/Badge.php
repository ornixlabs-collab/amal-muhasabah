<?php

namespace App\Enums;

/**
 * Milestone badges that unlock on their own from the logs. `target` is in
 * the badge's own unit: days in a row, pages, times or entries.
 */
enum Badge: string
{
    case Fajr40 = 'fajr_40';
    case Tahajjud7 = 'tahajjud_7';
    case AdhkarMonth = 'adhkar_month';
    case QuranKhatm = 'quran_khatm';
    case Istighfar10k = 'istighfar_10k';
    case Muhasabah4 = 'muhasabah_4';

    public function target(): int
    {
        return match ($this) {
            self::Fajr40 => 40,
            self::Tahajjud7 => 7,
            self::AdhkarMonth => 30,
            self::QuranKhatm => 604,
            self::Istighfar10k => 10_000,
            self::Muhasabah4 => 4,
        };
    }

    public function title(): string
    {
        return __("achievements.badges.{$this->value}.title");
    }

    public function description(): string
    {
        return __("achievements.badges.{$this->value}.description");
    }
}
