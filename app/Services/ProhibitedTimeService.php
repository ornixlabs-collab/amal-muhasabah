<?php

namespace App\Services;

use App\Models\AmalItem;
use App\Models\DailyLog;
use App\Support\Prayer\ProhibitedWindow;
use Carbon\CarbonImmutable;

/**
 * The times of day when salah should not be prayed. Three are strict, for
 * everyone: from sunrise until the sun has risen, the zawal just before
 * Dhuhr, and the setting of the sun before Maghrib. Two hold back only nafl,
 * and begin when the user ticks Fajr or Asr: after Fajr until sunrise, and
 * after Asr until the sunset window.
 */
class ProhibitedTimeService
{
    /** Minutes after sunrise until nafl may be prayed (Ishraq). */
    public const SUNRISE_MINUTES = 15;

    /** Minutes before Dhuhr for the zawal. */
    public const ZAWAL_MINUTES = 10;

    /** Minutes before Maghrib when the sun is setting. */
    public const SUNSET_MINUTES = 15;

    /** Nafl salah that cannot be ticked while a window is open. */
    public const NAFL_KEYS = ['duha', 'tahajjud'];

    public function __construct(private PrayerTimeService $prayers) {}

    /**
     * The window open at $now, a strict one before a nafl-only one.
     */
    public function at(CarbonImmutable $now): ?ProhibitedWindow
    {
        $open = array_filter($this->windows($now), fn (ProhibitedWindow $window): bool => $window->covers($now));
        usort($open, fn (ProhibitedWindow $a, ProhibitedWindow $b): int => $b->isStrict() <=> $a->isStrict());

        return $open[0] ?? null;
    }

    /**
     * Every window of $date's day, in order.
     *
     * @return list<ProhibitedWindow>
     */
    public function windows(CarbonImmutable $date): array
    {
        $day = $this->prayers->forDate($date);
        $sunrise = $day->at('sunrise');
        $sunsetStart = $day->at('maghrib')->subMinutes(self::SUNSET_MINUTES);

        $windows = [
            new ProhibitedWindow('sunrise', $sunrise, $sunrise->addMinutes(self::SUNRISE_MINUTES)),
            new ProhibitedWindow('zawal', $day->at('dhuhr')->subMinutes(self::ZAWAL_MINUTES), $day->at('dhuhr')),
            new ProhibitedWindow('sunset', $sunsetStart, $day->at('maghrib')),
        ];

        $fajrPrayed = $this->prayedAt('fajr', $date);
        if ($fajrPrayed !== null && $fajrPrayed->lessThan($sunrise)) {
            $windows[] = new ProhibitedWindow('after_fajr', $fajrPrayed->max($day->at('fajr')), $sunrise);
        }

        $asrPrayed = $this->prayedAt('asr', $date);
        if ($asrPrayed !== null && $asrPrayed->lessThan($sunsetStart)) {
            $windows[] = new ProhibitedWindow('after_asr', $asrPrayed->max($day->at('asr')), $sunsetStart);
        }

        usort($windows, fn (ProhibitedWindow $a, ProhibitedWindow $b): int => $a->start <=> $b->start);

        return $windows;
    }

    public function blocksNafl(string $itemKey, CarbonImmutable $now): ?ProhibitedWindow
    {
        return in_array($itemKey, self::NAFL_KEYS, true) ? $this->at($now) : null;
    }

    /** When the user ticked $key on $date's day, or null if not done. */
    private function prayedAt(string $key, CarbonImmutable $date): ?CarbonImmutable
    {
        $itemId = AmalItem::where('key', $key)->value('id');
        if ($itemId === null) {
            return null;
        }

        $log = DailyLog::where('amal_item_id', $itemId)
            ->whereDate('date', $date->toDateString())
            ->where('done', true)
            ->first();

        return $log?->updated_at === null ? null : CarbonImmutable::instance($log->updated_at);
    }
}
