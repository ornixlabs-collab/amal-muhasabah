<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Dates as the user reads them, in the app language.
 */
final class DateText
{
    /** "শনিবার, ১৯ ডিসেম্বর ২০২৬" / "Saturday, 19 December 2026" */
    public static function long(CarbonInterface $date): string
    {
        return self::format($date, 'dddd, D MMMM YYYY');
    }

    /** "শনিবার, ১৯ ডিসেম্বর" / "Saturday, 19 December": a nearby day, without its year. */
    public static function nearDay(CarbonInterface $date): string
    {
        return self::format($date, 'dddd, D MMMM');
    }

    /** "১৯ ডিসেম্বর ২০২৬" / "19 December 2026" */
    public static function day(CarbonInterface $date): string
    {
        return self::format($date, 'D MMMM YYYY');
    }

    /** "ডিসেম্বর ২০২৬" / "December 2026" */
    public static function month(CarbonInterface $date): string
    {
        return self::format($date, 'MMMM YYYY');
    }

    /** "৫:১৪" / "5:14 AM": Bengali readers know the part of the day from context. */
    public static function time(CarbonInterface $date): string
    {
        return self::format($date, AppLocale::current() === 'bn' ? 'h:mm' : 'h:mm A');
    }

    /**
     * The clock split in three: "রাত", "১২:০৮", "মিনিট" in Bangla, where the
     * part of the day says what AM and PM would; "", "12:08 AM", "" in English.
     *
     * @return array{period: string, time: string, suffix: string}
     */
    public static function clock(CarbonInterface $date): array
    {
        $periods = self::periods();

        if ($periods === []) {
            return ['period' => '', 'time' => self::time($date), 'suffix' => ''];
        }

        $period = collect($periods)
            ->filter(fn (string $word, int $from): bool => $from <= $date->hour)
            ->last() ?? end($periods);

        return ['period' => $period, 'time' => self::time($date), 'suffix' => self::minuteSuffix()];
    }

    /**
     * Words for the parts of the day, keyed by the hour each starts at; none
     * in English, which says AM and PM instead.
     *
     * @return array<int, string>
     */
    public static function periods(): array
    {
        $periods = __('amal.today.periods');

        return is_array($periods) ? array_filter($periods, fn (string $word): bool => $word !== '') : [];
    }

    /** "মিনিট" after the Bangla clock; nothing in English. */
    public static function minuteSuffix(): string
    {
        return self::periods() === [] ? '' : (string) __('amal.today.minute_suffix');
    }

    /** Milliseconds until a clock showing $now has to change. */
    public static function untilNextMinute(CarbonInterface $now): int
    {
        return 60_000 - $now->second * 1000 - intdiv($now->microsecond, 1000);
    }

    /** "রবিবার" / "Sunday" */
    public static function weekday(CarbonInterface $date): string
    {
        return self::format($date, 'dddd');
    }

    /** "শনি" / "Sat", from the journal's own short names. */
    public static function shortWeekday(CarbonInterface $date): string
    {
        return __('amal.weekdays')[$date->dayOfWeek];
    }

    /**
     * "১৯–২৫ ডিসেম্বর ২০২৬", "২৮ ডিসেম্বর – ৩ জানুয়ারি ২০২৭" or, across a
     * year, "২৮ ডিসেম্বর ২০২৬ – ৩ জানুয়ারি ২০২৭".
     */
    public static function range(CarbonInterface $start, CarbonInterface $end): string
    {
        return match (true) {
            $start->isSameMonth($end) => BanglaNumber::digits($start->day).'–'.self::format($end, 'D MMMM YYYY'),
            $start->isSameYear($end) => self::format($start, 'D MMMM').' – '.self::format($end, 'D MMMM YYYY'),
            default => self::format($start, 'D MMMM YYYY').' – '.self::format($end, 'D MMMM YYYY'),
        };
    }

    private static function format(CarbonInterface $date, string $pattern): string
    {
        return BanglaNumber::digits($date->locale(AppLocale::current())->isoFormat($pattern));
    }
}
