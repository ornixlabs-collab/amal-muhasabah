<?php

namespace App\Services;

use App\Enums\AmalCategory;
use App\Models\AmalItem;
use App\Models\Setting;
use App\Support\Prayer\PrayerDay;
use App\Support\Preferences;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Friday (Jumu'ah) mode: on Fridays Dhuhr is shown as Jumu'ah, the Friday
 * sunnah join the checklist, and the day has three parts with words of their
 * own: getting ready, leaving for the masjid, and the hour of acceptance.
 * Like the Islamic day, the Jumu'ah look runs from Thursday's Maghrib (the
 * night of Jumu'ah, for Al-Kahf) until Friday's Maghrib.
 */
class JumuahService
{
    public const MODE = 'jumuah_mode';

    public const PRAYS = 'jumuah_prays';

    /** How long before Jumu'ah "time to leave" starts. */
    public const LEAVE_MINUTES = 60;

    public function __construct(private PrayerTimeService $prayers) {}

    public function isOn(): bool
    {
        return (bool) Preferences::read(self::MODE, true);
    }

    public function prays(): bool
    {
        return (bool) Preferences::read(self::PRAYS, true);
    }

    /**
     * Turns the mode on or off, and the Friday sunnah with it.
     */
    public function setOn(bool $on): void
    {
        Setting::put(self::MODE, $on);
        AmalItem::query()->where('category', AmalCategory::Jumuah)->update(['is_active' => $on]);
    }

    public function setPrays(bool $prays): void
    {
        Setting::put(self::PRAYS, $prays);
    }

    public function isJumuah(CarbonInterface $date): bool
    {
        return $this->isOn() && $date->isFriday();
    }

    /**
     * When the Jumu'ah look lasts for the Friday of $date's week, or null
     * when $date is neither that Thursday nor that Friday.
     *
     * @return ?array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function window(CarbonInterface $date): ?array
    {
        $friday = CarbonImmutable::instance($date)->startOfDay();

        if ($friday->isThursday()) {
            $friday = $friday->addDay();
        }

        if (! $this->isJumuah($friday)) {
            return null;
        }

        return [
            'start' => $this->prayers->forDate($friday->subDay())->at('maghrib'),
            'end' => $this->prayers->forDate($friday)->at('maghrib'),
        ];
    }

    /** Is $now inside the Jumu'ah look (Thursday's Maghrib to Friday's)? */
    public function isJumuahAt(CarbonImmutable $now): bool
    {
        $window = $this->window($now);

        return $window !== null && $now->greaterThanOrEqualTo($window['start']) && $now->lessThan($window['end']);
    }

    /** "জুমুআর রাত" on Thursday night, "জুমুআর দিন" on Friday. */
    public function labelAt(CarbonImmutable $now): string
    {
        return __($now->isThursday() ? 'prayer.jumuah.night' : 'prayer.jumuah.day');
    }

    /**
     * The name to show for one of the five prayers on $date: Dhuhr becomes
     * Jumu'ah on a Friday for those who pray it.
     *
     * @param  string  $name  one of PrayerDay::PRAYERS
     */
    public function prayerName(string $name, CarbonInterface $date): string
    {
        return $name === 'dhuhr' && $this->prays() && $this->isJumuah($date) ? 'jumuah' : $name;
    }

    /**
     * The parts of a Friday that have words of their own, in order.
     *
     * @return list<array{kind: string, label: string, start: CarbonImmutable, end: CarbonImmutable}>
     */
    public function parts(CarbonInterface $date): array
    {
        if (! $this->isJumuah($date)) {
            return [];
        }

        $day = $this->prayers->forDate($date);
        $parts = [];

        if ($this->prays()) {
            $leave = $day->at('dhuhr')->subMinutes(self::LEAVE_MINUTES);
            $parts[] = $this->part('prepare', $day->at('fajr'), $leave);
            $parts[] = $this->part('leave', $leave, $day->at('dhuhr'));
        } else {
            $parts[] = $this->part('prepare', $day->at('fajr'), $day->at('dhuhr'));
        }

        $parts[] = $this->part('dua', $day->at('asr'), $day->at('maghrib'));

        return $parts;
    }

    /**
     * The part of the Friday at $now, if any.
     *
     * @return ?array{kind: string, label: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    public function partAt(CarbonImmutable $now): ?array
    {
        if (! $this->isJumuahAt($now)) {
            return null;
        }

        if ($now->isThursday()) {
            return $this->part('kahf', $this->window($now)['start'], $now->addDay()->startOfDay());
        }

        foreach ($this->parts($now) as $part) {
            if ($now->greaterThanOrEqualTo($part['start']) && $now->lessThan($part['end'])) {
                return $part;
            }
        }

        return null;
    }

    /**
     * @return array{kind: string, label: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    private function part(string $kind, CarbonImmutable $start, CarbonImmutable $end): array
    {
        return ['kind' => $kind, 'label' => __('prayer.jumuah.'.$kind), 'start' => $start, 'end' => $end];
    }
}
