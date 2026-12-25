<?php

namespace App\Support;

use App\Enums\AmalCategory;
use App\Models\AmalItem;

/**
 * The Lucide icon (resources/icons) of each amal. The user's own amal use
 * the icon of their category.
 */
final class AmalIcon
{
    private const ITEMS = [
        'fajr' => 'sunrise',
        'dhuhr' => 'sun',
        'asr' => 'haze',
        'maghrib' => 'sunset',
        'isha' => 'moon-star',
        'jumuah' => 'mosque',
        'jumuah_ghusl' => 'droplets',
        'jumuah_attar' => 'sparkles',
        'jumuah_kahf' => 'book-open-text',
        'jumuah_early' => 'mosque',
        'jumuah_dua' => 'hand-helping',
        'sunnah_muakkadah' => 'scroll-text',
        'witr' => 'moon',
        'tahajjud' => 'star',
        'duha' => 'sun-dim',
        'tilawah' => 'book-open',
        'tafsir' => 'lightbulb',
        'hifz' => 'bookmark',
        'morning_adhkar' => 'sun',
        'evening_adhkar' => 'sun-moon',
        'post_salah_tasbih' => 'fingerprint',
        'istighfar' => 'droplets',
        'durood' => 'heart',
        'bedtime_amal' => 'bed-double',
        'ilm' => 'graduation-cap',
        'sadaqah' => 'hand-coins',
        'family_ties' => 'users-round',
        'guard_tongue' => 'message-circle-off',
        'guard_gaze' => 'eye-off',
        'nafl_fast' => 'leaf',
        'self_reckoning' => 'notebook-pen',
    ];

    private const CATEGORIES = [
        AmalCategory::FardSalah->value => 'mosque',
        AmalCategory::Jumuah->value => 'star',
        AmalCategory::SunnahSalah->value => 'sparkles',
        AmalCategory::Quran->value => 'book-open-text',
        AmalCategory::Dhikr->value => 'hand-helping',
        AmalCategory::IlmHuquq->value => 'heart-handshake',
        AmalCategory::Tazkiyah->value => 'sprout',
    ];

    public static function forItem(AmalItem $item): string
    {
        return isset(self::ITEMS[$item->key]) ? 'custom:'.self::ITEMS[$item->key] : self::forCategory($item->category);
    }

    public static function forCategory(AmalCategory $category): string
    {
        return 'custom:'.self::CATEGORIES[$category->value];
    }

    /**
     * @param  string  $name  one of PrayerDay::PRAYERS
     */
    public static function forPrayer(string $name): string
    {
        return 'custom:'.self::ITEMS[$name];
    }

    /**
     * @return list<string> every icon used, without the "custom:" prefix
     */
    public static function all(): array
    {
        return array_values(array_unique([...self::ITEMS, ...self::CATEGORIES]));
    }
}
