<?php

namespace App\Support\Prayer;

use App\Support\BanglaNumber;

/**
 * A day of the Hijri (Umm al-Qura) calendar.
 */
final readonly class HijriDate
{
    public function __construct(
        public int $day,
        public int $month,
        public int $year,
    ) {}

    /** "৯ রজব ১৪৪৮ হিজরি" / "9 Rajab 1448 AH" */
    public function label(): string
    {
        return BanglaNumber::digits(__('prayer.hijri_date', [
            'day' => $this->day,
            'month' => __('prayer.hijri_months')[$this->month],
            'year' => $this->year,
        ]));
    }

    /** The three white days (13–15) of each Hijri month. */
    public function isWhiteDay(): bool
    {
        return $this->day >= 13 && $this->day <= 15;
    }
}
