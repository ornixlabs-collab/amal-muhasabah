<?php

namespace App\Enums;

/**
 * The sections of the printed journal, in journal order. Jumu'ah holds the
 * Friday sunnah and only has amal on Fridays.
 */
enum AmalCategory: string
{
    case FardSalah = 'fard_salah';
    case Jumuah = 'jumuah';
    case SunnahSalah = 'sunnah_salah';
    case Quran = 'quran';
    case Dhikr = 'dhikr';
    case IlmHuquq = 'ilm_huquq';
    case Tazkiyah = 'tazkiyah';

    public function label(): string
    {
        return __("amal.categories.{$this->value}");
    }

    /**
     * Theme colour of the section; "-tint" is the pale one behind its icon.
     */
    public function color(): string
    {
        return 'cat-'.str_replace('_', '-', $this->value);
    }

    /**
     * Position of the section in the journal, starting at 0.
     */
    public function position(): int
    {
        return array_search($this, self::cases(), true);
    }
}
