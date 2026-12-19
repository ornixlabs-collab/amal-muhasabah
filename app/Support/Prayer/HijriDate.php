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

    /** "১০ রজব ১৪৪৮" / "10 Rajab 1448" */
    public function short(): string
    {
        return BanglaNumber::digits(__('prayer.hijri_short', [
            'day' => $this->day,
            'month' => __('prayer.hijri_months')[$this->month],
            'year' => $this->year,
        ]));
    }

    /** "হিজরি · চাঁদের ১০ম রাত" / "AH · Night 10 of the moon" */
    public function moonNight(): string
    {
        return __('prayer.moon_night', ['nth' => BanglaNumber::ordinal($this->day)]);
    }

    /** The three white days (13–15) of each Hijri month. */
    public function isWhiteDay(): bool
    {
        return $this->day >= 13 && $this->day <= 15;
    }
}
